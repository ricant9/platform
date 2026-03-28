<?php
// src/Controller/AuthController.php

namespace App\Controller;

use App\Entity\User;
use App\Entity\ActivityLog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;

class AuthController extends AbstractController
{
    #[Route('/signin', name: 'app_signin')]
    #[Route('/login', name: 'app_login')]
    public function signin(AuthenticationUtils $authenticationUtils, EntityManagerInterface $entityManager): Response
    {
        // If already logged in, redirect to appropriate dashboard
        if ($this->getUser()) {
            // Log login activity
            $activityLog = new ActivityLog('login', $this->getUser(), $this->getClientIp());
            $entityManager->persist($activityLog);
            $entityManager->flush();

            if ($this->isGranted('ROLE_ADMIN')) {
                return $this->redirectToRoute('admin_dashboard');
            }
            if ($this->isGranted('ROLE_MANAGER')) {
                return $this->redirectToRoute('manager_dashboard');
            }
            if ($this->isGranted('ROLE_STAFF')) {
                return $this->redirectToRoute('staff_dashboard');
            }
            return $this->redirectToRoute('user_dashboard');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('auth/signin.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/signup', name: 'app_signup')]
    public function signup(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): Response
    {
        // Prevent signed-in users from accessing signup
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        if ($request->isMethod('POST')) {
            $user = new User();
            $user->setEmail($request->request->get('email'));
            $user->setFullName($request->request->get('full_name'));
            $user->setPhone($request->request->get('phone'));
            
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $request->request->get('password')
            );
            $user->setPassword($hashedPassword);
            
            $entityManager->persist($user);
            
            // Log user creation activity
            $activityLog = new ActivityLog('create_user', $user, $this->getClientIp());
            $entityManager->persist($activityLog);
            
            $entityManager->flush();

            $this->addFlash('success', 'Account created successfully! You can now sign in.');
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('auth/signup.html.twig');
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        // Log logout activity before logout
        if ($this->getUser()) {
            $entityManager = $this->container->get('doctrine')->getManager();
            $activityLog = new ActivityLog('logout', $this->getUser(), $this->getClientIp());
            $entityManager->persist($activityLog);
            $entityManager->flush();
        }
        
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    /**
     * Get client IP address
     */
    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}