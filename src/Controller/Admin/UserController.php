<?php
// src/Controller/Admin/UserController.php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Entity\ActivityLog;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    #[Route('/', name: 'admin_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_user_new', methods: ['GET', 'POST'])]
        public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
        {
            $user = new User();
            
            // Add form options for admin creation
            $form = $this->createForm(UserType::class, $user, [
                'show_role_field' => true,
                'show_active_field' => true,
                'is_edit' => false,
                'current_role' => 'ROLE_USER', // Default role for new users
            ]);
            
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                // Hash the password
                if ($plainPassword = $form->get('plainPassword')->getData()) {
                    $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
                    $user->setPassword($hashedPassword);
                }
                
                // Handle roles from unmapped field
                if ($form->has('roles')) {
                    $roles = $form->get('roles')->getData();
                    // Ensure roles is an array
                    $user->setRoles(is_array($roles) ? $roles : [$roles]);
                }

                $entityManager->persist($user);
                
                // Log activity
                $activityLog = new ActivityLog('create_user', $this->getUser(), $this->getClientIp(), "Created user: {$user->getEmail()}");
                $entityManager->persist($activityLog);
                
                $entityManager->flush();

                $this->addFlash('success', 'User created successfully.');
                return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
            }

            return $this->render('admin/user/new.html.twig', [
                'user' => $user,
                'form' => $form->createView(),
            ]);
        }

    #[Route('/{id}', name: 'admin_user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
        ]);
    }

   #[Route('/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
        public function edit(Request $request, User $user, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
        {
            // Get user's current role (first role in array)
            $currentRole = $user->getRoles()[0] ?? 'ROLE_USER';
            
            $form = $this->createForm(UserType::class, $user, [
                'show_role_field' => true,
                'show_active_field' => true,
                'is_edit' => true,
                'current_role' => $currentRole,
            ]);
            
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                // Update password if provided
                if ($plainPassword = $form->get('plainPassword')->getData()) {
                    $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
                    $user->setPassword($hashedPassword);
                }
                
                // Handle roles from unmapped field
                if ($form->has('roles')) {
                    $roles = $form->get('roles')->getData();
                    // Ensure roles is an array
                    $user->setRoles(is_array($roles) ? $roles : [$roles]);
                }

                $user->setUpdatedAt(new \DateTime());
                
                // Log activity
                $activityLog = new ActivityLog('update_user', $this->getUser(), $this->getClientIp(), "Updated user: {$user->getEmail()}");
                $entityManager->persist($activityLog);
                
                $entityManager->flush();

                $this->addFlash('success', 'User updated successfully.');
                return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
            }

            return $this->render('admin/user/edit.html.twig', [
                'user' => $user,
                'form' => $form->createView(),
            ]);
        }

    #[Route('/{id}', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
            $userEmail = $user->getEmail();
            
            // Log activity before deletion
            $activityLog = new ActivityLog('delete_user', $this->getUser(), $this->getClientIp(), "Deleted user: {$userEmail}");
            $entityManager->persist($activityLog);
            
            $entityManager->remove($user);
            $entityManager->flush();

            $this->addFlash('success', 'User deleted successfully.');
        }

        return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/toggle-active', name: 'admin_user_toggle_active', methods: ['POST'])]
    public function toggleActive(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('toggle-active'.$user->getId(), $request->request->get('_token'))) {
            $user->setIsActive(!$user->getIsActive());
            $user->setUpdatedAt(new \DateTime());
            
            $status = $user->getIsActive() ? 'activated' : 'deactivated';
            $activityLog = new ActivityLog('update_user', $this->getUser(), $this->getClientIp(), "{$status} user: {$user->getEmail()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', "User {$status} successfully.");
        }

        return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}