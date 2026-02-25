<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\PostRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    /**
     * @Route("/", name="app_home", methods={"GET"})
     * @Route("/posts", name="post_index", methods={"GET"})
     * @Route("/events", name="event_index", methods={"GET"})
     */
    public function index(
        Request $request,
        PostRepository $postRepository,
        CategoryRepository $categoryRepository,
        PaginatorInterface $paginator
    ): Response {
        $filters = [
            'q' => trim((string) $request->query->get('q')),
            'category' => trim((string) $request->query->get('category')),
        ];
        $queryBuilder = $postRepository->createSearchQueryBuilder(
            $filters['q'] ?: null,
            $filters['category'] ?: null
        );
        $pagination = $paginator->paginate($queryBuilder, $request->query->getInt('page', 1), 6);

        return $this->render('home/index.html.twig', [
            'posts' => $pagination,
            'categories' => $categoryRepository->findAllOrdered(),
            'filters' => $filters,
        ]);
    }
}
