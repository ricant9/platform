<?php
// src/DataFixtures/UserFixtureSimple.php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtureSimple extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Predefined users data
        $usersData = [
            [
                'email' => 'admin@example.com',
                'password' => 'admin123',
                'fullName' => 'System Administrator',
                'roles' => ['ROLE_ADMIN'],
                'phone' => '+1-555-0101',
                'address' => '123 Admin Street, Tech City',
                'isActive' => true,
            ],
            [
                'email' => 'manager@example.com',
                'password' => 'manager123',
                'fullName' => 'Project Manager',
                'roles' => ['ROLE_MANAGER'],
                'phone' => '+1-555-0102',
                'address' => '456 Manager Ave, Business District',
                'isActive' => true,
            ],
            [
                'email' => 'staff@example.com',
                'password' => 'staff123',
                'fullName' => 'Support Staff',
                'roles' => ['ROLE_STAFF'],
                'phone' => '+1-555-0103',
                'address' => '789 Support Blvd, Help Center',
                'isActive' => true,
            ],
            [
                'email' => 'john.doe@example.com',
                'password' => 'customer123',
                'fullName' => 'John Doe',
                'roles' => ['ROLE_USER'],
                'phone' => '+1-555-0104',
                'address' => '101 Customer Lane, Client Town',
                'isActive' => true,
            ],
            [
                'email' => 'jane.smith@example.com',
                'password' => 'customer456',
                'fullName' => 'Jane Smith',
                'roles' => ['ROLE_USER'],
                'phone' => '+1-555-0105',
                'address' => '202 User Street, Customer City',
                'isActive' => false, // Inactive user
            ],
        ];

        foreach ($usersData as $userData) {
            $user = new User();
            $user->setEmail($userData['email']);
            $user->setFullName($userData['fullName']);
            $user->setRoles($userData['roles']);
            $user->setPhone($userData['phone']);
            $user->setAddress($userData['address']);
            $user->setIsActive($userData['isActive']);

            // Hash password
            $hashedPassword = $this->passwordHasher->hashPassword($user, $userData['password']);
            $user->setPassword($hashedPassword);

            $manager->persist($user);
        }

        $manager->flush();
    }
}