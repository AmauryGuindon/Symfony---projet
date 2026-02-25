<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Post;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        $categories = [];
        foreach ([
            ['name' => 'Symfony', 'slug' => 'symfony', 'color' => '#0d6efd'],
            ['name' => 'PHP', 'slug' => 'php', 'color' => '#198754'],
            ['name' => 'Base de donnees', 'slug' => 'database', 'color' => '#dc3545'],
            ['name' => 'Frontend', 'slug' => 'frontend', 'color' => '#6f42c1'],
        ] as $seed) {
            $category = new Category();
            $category->setName($seed['name']);
            $category->setSlug($seed['slug']);
            $category->setColor($seed['color']);
            $manager->persist($category);
            $categories[] = $category;
        }

        $users = [];
        $admin = new User();
        $admin->setEmail('admin@blog.test');
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);
        $users[] = $admin;

        for ($i = 1; $i <= 6; ++$i) {
            $user = new User();
            $user->setEmail(sprintf('user%d@blog.test', $i));
            $user->setFirstName($faker->firstName());
            $user->setLastName($faker->lastName());
            $user->setRoles(['ROLE_USER']);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
            $manager->persist($user);
            $users[] = $user;
        }

        for ($i = 0; $i < 24; ++$i) {
            $post = new Post();
            $post->setTitle($faker->sentence(6));
            $post->setContent(implode("\n\n", $faker->paragraphs(4)));
            $post->setCategory($categories[array_rand($categories)]);
            $post->setAuthor($users[array_rand($users)]);

            $createdAt = new \DateTimeImmutable($faker->dateTimeBetween('-3 months', 'now')->format('Y-m-d H:i:s'));
            $post->setCreatedAt($createdAt);
            $post->setUpdatedAt($createdAt);
            $manager->persist($post);

            $commentCount = random_int(0, 5);
            for ($j = 0; $j < $commentCount; ++$j) {
                $comment = new Comment();
                $comment->setPost($post);
                $comment->setAuthor($users[array_rand($users)]);
                $comment->setContent($faker->paragraph(2));
                $comment->setCreatedAt(new \DateTimeImmutable($faker->dateTimeBetween($createdAt->format('Y-m-d H:i:s'), 'now')->format('Y-m-d H:i:s')));
                $manager->persist($comment);
            }
        }

        $manager->flush();
    }
}
