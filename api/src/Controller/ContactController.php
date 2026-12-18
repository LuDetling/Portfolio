<?php

namespace App\Controller;

use App\Entity\Contact;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ContactController extends AbstractController
{
    public function __construct(
        private MailerInterface $mailer,
        private EntityManagerInterface $em,
        // Adresse qui envoie ET reçoit les messages du formulaire (avec Gmail, ce doit être l'adresse du compte)
        #[Autowire('%env(CONTACT_EMAIL)%')]
        private string $contactEmail,
    ) {
    }

    #[Route('/api/contact', name: 'contact', methods: ['POST'])]
    public function index(Request $request, ValidatorInterface $validator): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['message' => 'Requête invalide'], Response::HTTP_BAD_REQUEST);
        }

        // Honeypot : champ invisible pour les humains, rempli par les bots.
        // On répond "OK" sans rien faire pour ne pas renseigner le bot.
        if (!empty($data['website'])) {
            return $this->json('Votre message a bien été envoyé', Response::HTTP_OK);
        }

        $data = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $data);

        $constraints = new Assert\Collection(
            fields: [
                'firstname' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 100)],
                'lastname' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 100)],
                'email' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 255)],
                'phone' => new Assert\Optional([
                    new Assert\Type('string'),
                    new Assert\Length(max: 30),
                    new Assert\Regex('/^\+?[0-9\s.\-]*$/'),
                ]),
                'message' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(min: 5, max: 5000)],
            ],
            allowExtraFields: true,
        );

        $violations = $validator->validate($data, $constraints);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[trim($violation->getPropertyPath(), '[]')] = $violation->getMessage();
            }

            return $this->json([
                'message' => 'Erreur dans le formulaire',
                'errors' => $errors,
            ], Response::HTTP_BAD_REQUEST);
        }

        $firstname = $data['firstname'];
        $lastname = $data['lastname'];
        $email = $data['email'];
        $phone = $data['phone'] ?? null;
        $message = $data['message'];

        $contact = (new Contact())
            ->setEmail($email)
            ->setFirstname($firstname)
            ->setLastname($lastname)
            ->setPhone($phone ?: null)
            ->setMessage($message);
        $this->em->persist($contact);
        $this->em->flush();

        $e = fn (?string $value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $html = '<html><head><title>Portfolio</title></head><body>'
            . '<h1>' . $e($firstname . ' ' . $lastname) . '</h1>'
            . '<p>Email : ' . $e($email) . '</p>'
            . '<p>Téléphone : ' . $e($phone ?: '-') . '</p>'
            . '<p>' . nl2br($e($message)) . '</p>'
            . '</body></html>';

        $text = sprintf(
            "%s %s\nEmail : %s\nTéléphone : %s\n\n%s",
            $firstname,
            $lastname,
            $email,
            $phone ?: '-',
            $message
        );

        $subject = str_replace(["\r", "\n"], ' ', sprintf('Portfolio — nouveau message de %s %s', $firstname, $lastname));

        $mail = (new Email())
            ->from($this->contactEmail)
            ->to($this->contactEmail)
            ->replyTo($email)
            ->subject($subject)
            ->text($text)
            ->html($html);

        $this->mailer->send($mail);

        return $this->json('Votre message a bien été envoyé', Response::HTTP_OK);
    }
}
