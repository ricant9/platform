<?php
// src/Controller/User/SettingsController.php

namespace App\Controller\User;

use App\Entity\ActivityLog;
use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/user/settings')]
#[IsGranted('ROLE_USER')]
class SettingsController extends AbstractController
{
    #[Route('/profile', name: 'user_settings_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setUpdatedAt(new \DateTime());
            
            // Log activity
            $activityLog = new ActivityLog('update_user', $user, $this->getClientIp(), "Updated own profile");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Profile updated successfully.');
            return $this->redirectToRoute('user_settings_profile');
        }

        return $this->render('user/settings/profile.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/change-password', name: 'user_settings_change_password', methods: ['GET', 'POST'])]
    public function changePassword(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Check current password
            $currentPassword = $form->get('currentPassword')->getData();
            
            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $this->addFlash('error', 'Current password is incorrect.');
                return $this->redirectToRoute('user_settings_change_password');
            }

            // Set new password
            $newPassword = $form->get('newPassword')->getData();
            $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
            $user->setPassword($hashedPassword);
            $user->setUpdatedAt(new \DateTime());
            
            // Log activity
            $activityLog = new ActivityLog('update_user', $user, $this->getClientIp(), "Changed password");
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Password changed successfully.');
            return $this->redirectToRoute('user_settings_profile');
        }

        return $this->render('user/settings/change_password.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/order-history', name: 'user_settings_order_history', methods: ['GET'])]
    public function orderHistory(): Response
    {
        $user = $this->getUser();
        
        return $this->render('user/settings/order_history.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/delete-account', name: 'user_settings_delete_account', methods: ['GET', 'POST'])]
    public function deleteAccount(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            if ($this->isCsrfTokenValid('delete-account', $request->request->get('_token'))) {
                // Instead of deleting, we can deactivate the account
                $user->setIsActive(false);
                $user->setUpdatedAt(new \DateTime());
                
                // Log activity
                $activityLog = new ActivityLog('update_user', $user, $this->getClientIp(), "Deactivated account");
                $entityManager->persist($activityLog);
                
                $entityManager->flush();

                // Log out the user
                $this->container->get('security.token_storage')->setToken(null);
                $request->getSession()->invalidate();

                $this->addFlash('success', 'Your account has been deactivated. We\'re sorry to see you go!');
                return $this->redirectToRoute('app_home');
            }
        }

        return $this->render('user/settings/delete_account.html.twig');
    }

    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}