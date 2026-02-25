<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Post;
use App\Entity\User;
use App\Form\CommentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CommentController extends AbstractController
{
    /**
     * @Route("/post/{id}/comment", name="comment_new", methods={"POST"})
     */
    public function new(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $comment = new Comment();
        $form = $this->createForm(CommentType::class, $comment, [
            'action' => $this->generateUrl('comment_new', ['id' => $post->getId()]),
            'method' => 'POST',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $comment->setAuthor($user);
            $comment->setPost($post);
            $entityManager->persist($comment);
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire ajouté.');
        } else {
            $this->addFlash('error', 'Commentaire invalide.');
        }

        return $this->redirectToRoute('post_show', ['id' => $post->getId()]);
    }

    /**
     * @Route("/comment/{id}/delete", name="comment_delete", methods={"POST"})
     */
    public function delete(Request $request, Comment $comment, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();
        $post = $comment->getPost();
        if (!$post) {
            throw $this->createNotFoundException();
        }

        $canDelete = $comment->getAuthor() && $comment->getAuthor()->getId() === $user->getId();
        $canDelete = $canDelete || ($post->getAuthor() && $post->getAuthor()->getId() === $user->getId());
        $canDelete = $canDelete || in_array('ROLE_ADMIN', $user->getRoles(), true);

        if (!$canDelete) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete_comment_'.$comment->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($comment);
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire supprimé.');
        }

        return $this->redirectToRoute('post_show', ['id' => $post->getId()]);
    }
}
