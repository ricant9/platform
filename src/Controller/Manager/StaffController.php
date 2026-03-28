<?php
// src/Controller/Manager/StaffController.php

namespace App\Controller\Manager;

use App\Entity\User;
use App\Entity\ActivityLog;
use App\Form\StaffType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/staff')]
#[IsGranted('ROLE_MANAGER')]
class StaffController extends AbstractController
{
    #[Route('/', name: 'manager_staff_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        $staff = $userRepository->findByRole('ROLE_STAFF');
        $managers = $userRepository->findByRole('ROLE_MANAGER');

        return $this->render('manager/staff/index.html.twig', [
            'staff' => $staff,
            'managers' => $managers,
        ]);
    }

   #[Route('/new', name: 'manager_staff_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $staff = new User();
        
        // Add show_role_field option
        $form = $this->createForm(StaffType::class, $staff, [
            'show_role_field' => true,  // <-- ADD THIS
            'is_edit' => false,
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set staff role - get from the unmapped field
            if ($form->has('role')) {
                $role = $form->get('role')->getData();
                $staff->setRoles([$role]);
            } else {
                // Default to ROLE_STAFF if no role field
                $staff->setRoles(['ROLE_STAFF']);
            }
            
            // Hash password
            $hashedPassword = $passwordHasher->hashPassword($staff, $form->get('plainPassword')->getData());
            $staff->setPassword($hashedPassword);
            
            $entityManager->persist($staff);
            
            // Log activity
            $roleName = in_array('ROLE_MANAGER', $staff->getRoles()) ? 'Manager' : 'Staff';
            $activityLog = new ActivityLog('create_user', $this->getUser(), $this->getClientIp(), 
                "Created {$roleName}: {$staff->getEmail()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', "{$roleName} created successfully.");
            return $this->redirectToRoute('manager_staff_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('manager/staff/new.html.twig', [
            'staff' => $staff,
            'form' => $form->createView(),  // Make sure to use createView()
        ]);
    }
    #[Route('/{id}/demote', name: 'manager_staff_demote', methods: ['POST'])]
    public function demote(Request $request, User $staff, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('demote'.$staff->getId(), $request->request->get('_token'))) {
            // Don't allow demoting self
            if ($staff->getId() === $this->getUser()->getId()) {
                $this->addFlash('error', 'You cannot demote yourself.');
                return $this->redirectToRoute('manager_staff_edit', ['id' => $staff->getId()]);
            }
            
            // Only demote if currently a manager
            if (in_array('ROLE_MANAGER', $staff->getRoles())) {
                $staff->setRoles(['ROLE_STAFF']);
                $staff->setUpdatedAt(new \DateTime());
                
                $activityLog = new ActivityLog('update_user', $this->getUser(), $this->getClientIp(), 
                    "Demoted manager to staff: {$staff->getEmail()}");
                $entityManager->persist($activityLog);
                $entityManager->flush();
                
                $this->addFlash('success', 'Manager demoted to staff successfully.');
            } else {
                $this->addFlash('warning', 'User is not a manager.');
            }
        }
        
        return $this->redirectToRoute('manager_staff_edit', ['id' => $staff->getId()]);
    }

    #[Route('/{id}/promote', name: 'manager_staff_promote', methods: ['POST'])]
    public function promote(Request $request, User $staff, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('promote'.$staff->getId(), $request->request->get('_token'))) {
            // Only promote if currently staff
            if (in_array('ROLE_STAFF', $staff->getRoles())) {
                $staff->setRoles(['ROLE_MANAGER']);
                $staff->setUpdatedAt(new \DateTime());
                
                $activityLog = new ActivityLog('update_user', $this->getUser(), $this->getClientIp(), 
                    "Promoted staff to manager: {$staff->getEmail()}");
                $entityManager->persist($activityLog);
                $entityManager->flush();
                
                $this->addFlash('success', 'Staff promoted to manager successfully.');
            } else {
                $this->addFlash('warning', 'User is not a staff member.');
            }
        }
        
        return $this->redirectToRoute('manager_staff_edit', ['id' => $staff->getId()]);
    }

   #[Route('/{id}/edit', name: 'manager_staff_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $staff, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        // Get current role (first role in array)
        $currentRole = $staff->getRoles()[0] ?? 'ROLE_STAFF';
        
        $form = $this->createForm(StaffType::class, $staff, [
            'show_role_field' => true,      // <-- ADD THIS
            'is_edit' => true,
        ]);
        
        // Set current role as data for the form
        $form->get('role')->setData($currentRole);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Update role if changed
            if ($form->has('role')) {
                $role = $form->get('role')->getData();
                $staff->setRoles([$role]);
            }
            
            // Update password if provided
            if ($plainPassword = $form->get('plainPassword')->getData()) {
                $hashedPassword = $passwordHasher->hashPassword($staff, $plainPassword);
                $staff->setPassword($hashedPassword);
            }

            $staff->setUpdatedAt(new \DateTime());
            
            // Log activity
            $activityLog = new ActivityLog('update_user', $this->getUser(), $this->getClientIp(), 
                "Updated staff: {$staff->getEmail()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Staff updated successfully.');
            return $this->redirectToRoute('manager_staff_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('manager/staff/edit.html.twig', [
            'staff' => $staff,
            'form' => $form->createView(),  // Make sure to use createView()
        ]);
    }

    #[Route('/{id}/delete', name: 'manager_staff_delete', methods: ['POST'])]
    public function delete(Request $request, User $staff, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$staff->getId(), $request->request->get('_token'))) {
            // Don't allow deleting self
            if ($staff->getId() === $this->getUser()->getId()) {
                $this->addFlash('error', 'You cannot delete your own account.');
                return $this->redirectToRoute('manager_staff_index');
            }

            $staffEmail = $staff->getEmail();
            
            // Log activity before deletion
            $activityLog = new ActivityLog('delete_user', $this->getUser(), $this->getClientIp(), 
                "Deleted staff: {$staffEmail}");
            $entityManager->persist($activityLog);
            
            $entityManager->remove($staff);
            $entityManager->flush();

            $this->addFlash('success', 'Staff deleted successfully.');
        }

        return $this->redirectToRoute('manager_staff_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/toggle-active', name: 'manager_staff_toggle_active', methods: ['POST'])]
    public function toggleActive(Request $request, User $staff, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('toggle-active'.$staff->getId(), $request->request->get('_token'))) {
            $staff->setIsActive(!$staff->getIsActive());
            $staff->setUpdatedAt(new \DateTime());
            
            $status = $staff->getIsActive() ? 'activated' : 'deactivated';
            $activityLog = new ActivityLog('update_user', $this->getUser(), $this->getClientIp(), 
                "{$status} staff: {$staff->getEmail()}");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', "Staff {$status} successfully.");
        }

        return $this->redirectToRoute('manager_staff_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/manager/staff/{id}', name: 'manager_staff_show', methods: ['GET'])]
    public function show(Staff $staff): Response
    {
        return $this->render('manager/staff/show.html.twig', [
            'staff' => $staff,
        ]);
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}