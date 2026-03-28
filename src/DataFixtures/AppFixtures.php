<?php
// src/DataFixtures/AppFixtures.php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\Stock;
use App\Entity\OrderItem;
use App\Entity\ActivityLog;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Create users
        $users = $this->createUsers($manager);
        
        // Create ice cream products with stock
        $products = $this->createIceCreamProducts($manager);
        
        // Create ice cream shop orders with items
        $this->createIceCreamOrders($manager, $users, $products);
        
        // Create activity logs
        $this->createActivityLogs($manager, $users);
        
        $manager->flush();
    }

    private function createUsers(ObjectManager $manager): array
    {
        $users = [];
        
        // Admin user (ice cream shop owner)
        $admin = new User();
        $admin->setEmail('owner@icecream.com');
        
        if (method_exists($admin, 'setFullName')) {
            $admin->setFullName('Ice Cream Owner');
        } elseif (method_exists($admin, 'setName')) {
            $admin->setName('Ice Cream Owner');
        } elseif (method_exists($admin, 'setUsername')) {
            $admin->setUsername('icecreamowner');
        }
        
        if (method_exists($admin, 'setRoles')) {
            $admin->setRoles(['ROLE_ADMIN']);
        }
        
        if (method_exists($admin, 'setIsActive')) {
            $admin->setIsActive(true);
        }
        
        if (method_exists($admin, 'setPassword')) {
            $admin->setPassword('icecream123');
        }
        
        $manager->persist($admin);
        $users[] = $admin;
        
        // Staff users
        $staffData = [
            ['staff1@icecream.com', 'Emma Wilson', ['ROLE_STAFF']],
            ['staff2@icecream.com', 'James Brown', ['ROLE_STAFF']],
        ];
        
        foreach ($staffData as [$email, $name, $roles]) {
            $user = new User();
            $user->setEmail($email);
            
            if (method_exists($user, 'setFullName')) {
                $user->setFullName($name);
            } elseif (method_exists($user, 'setName')) {
                $user->setName($name);
            } elseif (method_exists($user, 'setUsername')) {
                $user->setUsername(strtolower(str_replace(' ', '', $name)));
            }
            
            if (method_exists($user, 'setRoles')) {
                $user->setRoles($roles);
            }
            
            if (method_exists($user, 'setIsActive')) {
                $user->setIsActive(true);
            }
            
            if (method_exists($user, 'setPassword')) {
                $user->setPassword('staff123');
            }
            
            $manager->persist($user);
            $users[] = $user;
        }
        
        // Customer users
        $customerData = [
            ['customer1@example.com', 'John Doe'],
            ['customer2@example.com', 'Jane Smith'],
            ['customer3@example.com', 'Mike Johnson'],
            ['customer4@example.com', 'Sarah Williams'],
        ];
        
        foreach ($customerData as [$email, $name]) {
            $user = new User();
            $user->setEmail($email);
            
            if (method_exists($user, 'setFullName')) {
                $user->setFullName($name);
            } elseif (method_exists($user, 'setName')) {
                $user->setName($name);
            } elseif (method_exists($user, 'setUsername')) {
                $user->setUsername(strtolower(str_replace(' ', '', $name)));
            }
            
            if (method_exists($user, 'setRoles')) {
                $user->setRoles(['ROLE_USER']);
            }
            
            if (method_exists($user, 'setIsActive')) {
                $user->setIsActive(true);
            }
            
            if (method_exists($user, 'setPassword')) {
                $user->setPassword('customer123');
            }
            
            $manager->persist($user);
            $users[] = $user;
        }
        
        return $users;
    }

    private function createIceCreamProducts(ObjectManager $manager): array
    {
        $products = [];
        $productData = [
            // Ice Cream Flavors (cones/cups)
            ['Vanilla Cone', 'Classic vanilla ice cream in a crunchy cone', 3.50, 'Ice Cream', false],
            ['Chocolate Cone', 'Rich chocolate ice cream in a cone', 3.50, 'Ice Cream', false],
            ['Strawberry Cone', 'Fresh strawberry ice cream in a cone', 3.50, 'Ice Cream', false],
            ['Mint Chocolate Chip Cone', 'Refreshing mint with chocolate chips', 4.00, 'Ice Cream', false],
            ['Cookies & Cream Cone', 'Vanilla ice cream with cookie pieces', 4.00, 'Ice Cream', false],
            ['Rocky Road Cone', 'Chocolate ice cream with nuts and marshmallows', 4.00, 'Ice Cream', true],
            ['Coffee Cone', 'Smooth coffee flavored ice cream', 3.75, 'Ice Cream', false],
            ['Pistachio Cone', 'Creamy pistachio ice cream', 4.25, 'Ice Cream', true],
            
            // Sundaes
            ['Hot Fudge Sundae', 'Vanilla ice cream with hot fudge and whipped cream', 5.50, 'Sundaes', false],
            ['Caramel Sundae', 'Vanilla ice cream with caramel sauce and nuts', 5.50, 'Sundaes', false],
            ['Strawberry Sundae', 'Vanilla ice cream with fresh strawberry sauce', 5.50, 'Sundaes', false],
            
            // Milkshakes
            ['Chocolate Milkshake', 'Creamy chocolate milkshake with whipped cream', 6.00, 'Milkshakes', false],
            ['Vanilla Milkshake', 'Classic vanilla milkshake', 6.00, 'Milkshakes', false],
            ['Strawberry Milkshake', 'Fresh strawberry milkshake', 6.00, 'Milkshakes', false],
            ['Oreo Milkshake', 'Vanilla milkshake with Oreo cookie pieces', 6.50, 'Milkshakes', false],
            
            // Ice Cream Cakes
            ['Ice Cream Cake Small', '8" round ice cream cake, serves 8-10', 24.99, 'Cakes', true],
            ['Ice Cream Cake Medium', '10" round ice cream cake, serves 12-15', 34.99, 'Cakes', true],
            ['Ice Cream Cake Large', '12" round ice cream cake, serves 20-25', 49.99, 'Cakes', true],
            
            // Toppings
            ['Sprinkles', 'Colorful sprinkles topping', 0.50, 'Toppings', false],
            ['Chocolate Chips', 'Chocolate chips topping', 0.75, 'Toppings', false],
            ['Caramel Sauce', 'Extra caramel sauce', 0.75, 'Toppings', false],
            ['Hot Fudge', 'Extra hot fudge sauce', 0.75, 'Toppings', false],
            ['Whipped Cream', 'Extra whipped cream', 0.50, 'Toppings', false],
            ['Cherry', 'Maraschino cherry', 0.25, 'Toppings', false],
            
            // Beverages
            ['Soft Drink', 'Coca-Cola, Sprite, or Fanta', 2.50, 'Beverages', false],
            ['Bottled Water', '500ml bottled water', 1.50, 'Beverages', false],
            ['Coffee', 'Fresh brewed coffee', 2.00, 'Beverages', false],
        ];
        
        foreach ($productData as [$name, $description, $price, $category, $isLimited]) {
            $product = new Product();
            $product->setName($name);
            $product->setDescription($description);
            $product->setPrice((string)$price);
            $product->setCategory($category);
            $product->setIsLimited($isLimited);
            $product->setIsActive(true);
            
            // Create stock for product
            $stock = new Stock();
            $stock->setProduct($product);
            
            // Set different stock levels based on product type
            if ($category === 'Ice Cream') {
                $stock->setQuantity(rand(50, 200));
            } elseif ($category === 'Cakes') {
                $stock->setQuantity(rand(5, 20));
            } elseif ($category === 'Toppings') {
                $stock->setQuantity(rand(100, 500));
            } else {
                $stock->setQuantity(rand(30, 100));
            }
            
            $stock->setMinimumStockLevel(10);
            
            $product->setStock($stock);
            
            $manager->persist($product);
            $manager->persist($stock);
            $products[] = $product;
        }
        
        return $products;
    }

    private function createIceCreamOrders(ObjectManager $manager, array $users, array $products): void
    {
        $statuses = ['pending', 'processing', 'completed', 'cancelled'];
        $deliveryTypes = ['Pickup', 'Delivery', 'Dine-in'];
        $iceNotes = [
            'Extra sprinkles please',
            'No whipped cream',
            'Add extra hot fudge',
            'Please pack carefully',
            'Allergy: contains nuts',
            'Birthday cake - add message',
            'Keep frozen until pickup',
            'Add cherry on top',
            'Make it extra cold',
            'Separate containers for toppings',
        ];
        
        // Create 30 sample ice cream orders
        for ($i = 0; $i < 30; $i++) {
            $order = new Order();
            
            // Set a random user
            $userIndex = rand(0, count($users) - 1);
            $order->setUser($users[$userIndex]);
            
            // Set random status (more likely to be completed for past orders)
            $statusWeights = [10, 15, 60, 15]; // pending, processing, completed, cancelled
            $statusIndex = $this->getWeightedRandom($statusWeights);
            $order->setStatus($statuses[$statusIndex]);
            
            // Set delivery type
            $deliveryIndex = rand(0, 2);
            $order->setDeliveryType($deliveryTypes[$deliveryIndex]);
            
            // Set random order date (more orders in summer months)
            $isSummer = rand(0, 1); // 50% chance of summer order
            if ($isSummer) {
                // Summer months (May-August)
                $month = rand(5, 8);
                $day = rand(1, 31);
                $orderDate = new \DateTime("2024-$month-$day");
            } else {
                // Other months
                $orderDate = new \DateTime('-' . rand(0, 365) . ' days');
            }
            
            // Set random time (ice cream shop hours: 10 AM - 10 PM)
            $orderDate->setTime(rand(10, 22), rand(0, 59), rand(0, 59));
            $order->setOrderDate($orderDate);
            
            // Add ice cream specific notes (30% chance)
            if (rand(0, 100) < 30) {
                $noteIndex = rand(0, count($iceNotes) - 1);
                $order->setNotes($iceNotes[$noteIndex]);
            }
            
            // Add random number of ice cream items (1-6)
            $itemCount = rand(1, 6);
            $selectedProducts = array_rand($products, min($itemCount, count($products)));
            
            if (!is_array($selectedProducts)) {
                $selectedProducts = [$selectedProducts];
            }
            
            foreach ($selectedProducts as $productIndex) {
                $orderItem = new OrderItem();
                $orderItem->setProduct($products[$productIndex]);
                
                // Different quantities for different product types
                $product = $products[$productIndex];
                if ($product->getCategory() === 'Cakes') {
                    $quantity = 1; // Cakes usually 1 per order
                } elseif ($product->getCategory() === 'Toppings') {
                    $quantity = rand(1, 3); // Multiple toppings
                } else {
                    $quantity = rand(1, 4); // Regular items
                }
                
                $orderItem->setQuantity($quantity);
                $orderItem->setUnitPrice($product->getPrice());
                $orderItem->setTotalPrice(bcmul($product->getPrice(), (string)$quantity, 2));
                $orderItem->setOrder($order);
                
                $order->addItem($orderItem);
                $manager->persist($orderItem);
            }
            
            $manager->persist($order);
        }
    }

    private function createActivityLogs(ObjectManager $manager, array $users): void
    {
        $actions = [
            'login', 'logout', 'create_product', 'update_product', 
            'create_order', 'update_order', 'update_stock', 'view_dashboard',
            'add_topping', 'create_cake', 'process_payment', 'temperature_check'
        ];
        
        // Create 50 sample activity logs for ice cream shop
        for ($i = 0; $i < 50; $i++) {
            $user = $users[rand(0, count($users) - 1)];
            $action = $actions[rand(0, count($actions) - 1)];
            $ip = '192.168.1.' . rand(1, 255);
            
            // Create ice cream shop specific details
            $details = null;
            switch ($action) {
                case 'create_product':
                    $flavors = ['Vanilla', 'Chocolate', 'Strawberry', 'Mint', 'Coffee'];
                    $details = 'Created new ice cream flavor: ' . $flavors[rand(0, count($flavors)-1)];
                    break;
                case 'update_product':
                    $details = 'Updated stock for ice cream cones';
                    break;
                case 'create_order':
                    $details = 'Created ice cream order for pickup';
                    break;
                case 'update_order':
                    $details = 'Updated order status to: ' . ['pending', 'processing', 'completed', 'cancelled'][rand(0, 3)];
                    break;
                case 'update_stock':
                    $ingredients = ['milk', 'cream', 'sugar', 'chocolate', 'strawberries'];
                    $details = 'Restocked ' . $ingredients[rand(0, count($ingredients)-1)];
                    break;
                case 'add_topping':
                    $toppings = ['sprinkles', 'chocolate chips', 'caramel', 'nuts'];
                    $details = 'Added ' . $toppings[rand(0, count($toppings)-1)] . ' topping to order';
                    break;
                case 'temperature_check':
                    $temp = rand(-18, -15);
                    $details = "Freezer temperature check: {$temp}°C";
                    break;
            }
            
            // Random date within last 30 days
            $logDate = new \DateTime('-' . rand(0, 30) . ' days');
            $logDate->setTime(rand(8, 22), rand(0, 59), rand(0, 59));
            
            $activityLog = new ActivityLog($action, $user, $ip, $details);
            $activityLog->setCreatedAt($logDate);
            
            $manager->persist($activityLog);
        }
    }
    
    private function getWeightedRandom(array $weights): int
    {
        $total = array_sum($weights);
        $random = rand(1, $total);
        
        $current = 0;
        foreach ($weights as $index => $weight) {
            $current += $weight;
            if ($random <= $current) {
                return $index;
            }
        }
        
        return 0;
    }
}