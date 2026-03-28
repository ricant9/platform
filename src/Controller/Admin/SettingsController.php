<?php
// src/Controller/Admin/SettingsController.php

namespace App\Controller\Admin;

use App\Entity\User;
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

#[Route('/admin/settings')]
#[IsGranted('ROLE_ADMIN')]
class SettingsController extends AbstractController
{
    #[Route('/profile', name: 'admin_settings_profile', methods: ['GET', 'POST'])]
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
            return $this->redirectToRoute('admin_settings_profile');
        }

        return $this->render('admin/settings/profile.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/change-password', name: 'admin_settings_change_password', methods: ['GET', 'POST'])]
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
                return $this->redirectToRoute('admin_settings_change_password');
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
            return $this->redirectToRoute('admin_settings_profile');
        }

        return $this->render('admin/settings/change_password.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/system', name: 'admin_settings_system', methods: ['GET'])]
public function system(EntityManagerInterface $entityManager): Response
{
    // Get database info
    $dbInfo = $this->getDatabaseInfo($entityManager);
    
    // System information - all PHP ini values should come from controller
    $systemInfo = [
        'php_version' => PHP_VERSION,
        'symfony_version' => \Symfony\Component\HttpKernel\Kernel::VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'N/A',
        'server_os' => php_uname('s') . ' ' . php_uname('r'),
        'server_ip' => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'N/A',
        'database_driver' => $dbInfo['driver'],
        'database_name' => $dbInfo['database'],
        'database_version' => $dbInfo['version'],
        'database_connected' => $dbInfo['connected'],
        'database_table_count' => $dbInfo['table_count'],
        'environment' => $this->getParameter('kernel.environment'),
        'debug_mode' => $this->getParameter('kernel.debug'),
        'timezone' => date_default_timezone_get(),
        'memory_limit' => ini_get('memory_limit'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'max_execution_time' => ini_get('max_execution_time'),
        'post_max_size' => ini_get('post_max_size'),
    ];

    return $this->render('admin/settings/system.html.twig', [
        'system_info' => $systemInfo,
        'db_info' => $dbInfo, // Optional: pass the full db_info array too
    ]);
}

private function getDatabaseInfo(EntityManagerInterface $entityManager): array
{
    $connection = $entityManager->getConnection();
    
    // Default values
    $dbInfo = [
        'connected' => false,
        'driver' => 'pdo_mysql',
        'database' => 'Unknown',
        'version' => 'Unknown',
        'table_count' => null,
    ];
    
    // Get basic info from connection parameters
    $params = $connection->getParams();
    $dbInfo['driver'] = $params['driver'] ?? 'pdo_mysql';
    $dbInfo['database'] = $params['dbname'] ?? 'Unknown';
    
    // Test the connection
    try {
        // This will throw an exception if not connected
        $connection->executeQuery('SELECT 1');
        $dbInfo['connected'] = true;
        
        // Try to get version
        try {
            $dbInfo['version'] = $connection->executeQuery('SELECT VERSION()')->fetchOne();
        } catch (\Exception $e) {
            // Version query failed, but connection is still OK
        }
    } catch (\Exception $e) {
        $dbInfo['connected'] = false;
        $dbInfo['error'] = $e->getMessage();
    }
    
    return $dbInfo;
}


    private function getClientIp(): ?string
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();
        return $request ? $request->getClientIp() : null;
    }
}