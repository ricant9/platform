<?php
// src/Controller/Admin/ActivityLogController.php

namespace App\Controller\Admin;

use App\Repository\ActivityLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/activity-logs')]
#[IsGranted('ROLE_ADMIN')]
class ActivityLogController extends AbstractController
{
    #[Route('/', name: 'admin_activity_log_index', methods: ['GET'])]
    public function index(ActivityLogRepository $activityLogRepository, Request $request): Response
    {
        $page = $request->query->getInt('page', 1);
        $limit = 50;
        
        $paginator = $activityLogRepository->findPaginated($page, $limit);

        return $this->render('admin/activity_log/index.html.twig', [
            'activity_logs' => $paginator,
            'current_page' => $page,
            'total_pages' => ceil(count($paginator) / $limit),
        ]);
    }

    #[Route('/filter', name: 'admin_activity_log_filter', methods: ['GET'])]
    public function filter(Request $request, ActivityLogRepository $activityLogRepository): Response
    {
        $filters = [
            'user' => $request->query->get('user'),
            'action' => $request->query->get('action'),
            'date_from' => $request->query->get('date_from'),
            'date_to' => $request->query->get('date_to'),
        ];

        $page = $request->query->getInt('page', 1);
        $limit = 50;
        
        $paginator = $activityLogRepository->findWithFilters($filters, $page, $limit);

        return $this->render('admin/activity_log/index.html.twig', [
            'activity_logs' => $paginator,
            'current_page' => $page,
            'total_pages' => ceil(count($paginator) / $limit),
            'filters' => $filters,
        ]);
    }

    #[Route('/{id}', name: 'admin_activity_log_show', methods: ['GET'])]
    public function show($id, ActivityLogRepository $activityLogRepository): Response
    {
        $activityLog = $activityLogRepository->find($id);

        if (!$activityLog) {
            throw $this->createNotFoundException('Activity log not found');
        }

        return $this->render('admin/activity_log/show.html.twig', [
            'activity_log' => $activityLog,
        ]);
    }

    #[Route('/clear-old', name: 'admin_activity_log_clear_old', methods: ['POST'])]
    public function clearOld(ActivityLogRepository $activityLogRepository): Response
    {
        $days = 90; // Keep logs for 90 days
        $deletedCount = $activityLogRepository->deleteOldLogs($days);

        $this->addFlash('success', "Cleared {$deletedCount} old activity logs (older than {$days} days).");
        return $this->redirectToRoute('admin_activity_log_index');
    }
}