<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Post;
use App\Entity\User;
use App\Form\CommentType;
use App\Form\PostType;
use App\Security\Voter\PostVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @Route("/post")
 */
class PostController extends AbstractController
{
    /**
     * @Route("/new", name="post_new", methods={"GET", "POST"})
     */
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $post = new Post();
        /** @var User $user */
        $user = $this->getUser();
        $post->setAuthor($user);

        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $post->touch();
            $this->handleImageUpload($form->get('imageFile')->getData(), $post, $slugger);
            $entityManager->persist($post);
            $entityManager->flush();
            $this->addFlash('success', 'Post créé avec succès.');

            return $this->redirectToRoute('post_show', ['id' => $post->getId()]);
        }

        return $this->render('post/new.html.twig', [
            'post' => $post,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/{id}", name="post_show", methods={"GET"})
     */
    public function show(Post $post): Response
    {
        $commentForm = null;
        if ($this->getUser()) {
            $commentForm = $this->createForm(CommentType::class, new Comment(), [
                'action' => $this->generateUrl('comment_new', ['id' => $post->getId()]),
                'method' => 'POST',
            ])->createView();
        }

        return $this->render('post/show.html.twig', [
            'post' => $post,
            'commentForm' => $commentForm,
        ]);
    }

    /**
     * @Route("/{id}/edit", name="post_edit", methods={"GET", "POST"})
     */
    public function edit(
        Request $request,
        Post $post,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted(PostVoter::EDIT, $post);

        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $post->touch();
            $this->handleImageUpload($form->get('imageFile')->getData(), $post, $slugger);
            $entityManager->flush();
            $this->addFlash('success', 'Post modifié.');

            return $this->redirectToRoute('post_show', ['id' => $post->getId()]);
        }

        return $this->render('post/edit.html.twig', [
            'post' => $post,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/{id}/delete", name="post_delete", methods={"POST"})
     */
    public function delete(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(PostVoter::DELETE, $post);

        if ($this->isCsrfTokenValid('delete_post_'.$post->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($post);
            $entityManager->flush();
            $this->addFlash('success', 'Post supprimé.');
        }

        return $this->redirectToRoute('post_index');
    }

    /**
     * @param mixed $imageFile
     */
    private function handleImageUpload($imageFile, Post $post, SluggerInterface $slugger): void
    {
        if (!$imageFile) {
            return;
        }

        $targetDir = $this->getParameter('kernel.project_dir').'/public/uploads/posts';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $originalFilename = pathinfo((string) $imageFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid('', true).'.'.$imageFile->guessExtension();

        try {
            $imageFile->move($targetDir, $newFilename);
            $post->setImage('/uploads/posts/'.$newFilename);
        } catch (FileException $exception) {
            $this->addFlash('error', 'Échec de l’upload de l’image.');
        }
    }
}
