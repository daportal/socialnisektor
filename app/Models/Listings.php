<?php declare(strict_types = 1);

namespace App\Models;

use App\Models\Database\Entity\Listing;
use App\Models\Database\EntityManager;
use DateInterval;
use Nette\Database\Explorer;
use Nette\Database\SqlLiteral;
use Nette\Database\UniqueConstraintViolationException;
use Nette\InvalidArgumentException;
use Nette\Security\AuthenticationException;
use Nette\Security\User;
use Nette\SmartObject;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;
use Nette\Utils\Random;
use Nette\Utils\Strings;

final class Listings
{

    use SmartObject;

    public const TYPES = [
        1 => 'Právníci',
        2 => 'Advokacie',
        3 => 'Notářství',
        4 => 'Exekutoři',
        5 => 'Soudnictví',
        0 => 'Ostatní',
    ];

    public const TYPES_LONG = [
        1 => 'Právníci (firemní, veřejná a státní správa)',
        2 => 'Advokacie (advokáti, koncipienti, odborná praxe)',
        3 => 'Notářství (notář, notářský koncipient, notářský kandidát, tajemník)',
        4 => 'Exekutoři (exekutor, exekutorský koncipient, exekutorský kandidát)',
        5 => 'Soudnictví (soudce, justiční kandidát, asistent soudce)',
        0 => 'Ostatní (administrativa, jiné)',
    ];

    public const REGIONS = [
        1 => 'Hlavní město Praha',
        'Karlovarský kraj',
        'Ústecký kraj',
        'Liberecký kraj',
        'Plzeňský kraj',
        'Středočeský kraj',
        'Jihočeský kraj',
        'Královehradecký kraj',
        'Pardubický kraj',
        'kraj Vysočina',
        'Moravskoslezský kraj',
        'Olomoucký kraj',
        'Jihomoravský kraj',
        'Zlínský kraj',
    ];

    public const REGIONS_TRANSFORMED = [
        1 => 'hlavni-mesto-praha',
        'karlovarsky-kraj',
        'ustecky-kraj',
        'liberecky-kraj',
        'plzensky-kraj',
        'stredocesky-kraj',
        'jihocesky-kraj',
        'kralovehradecky-kraj',
        'pardubicky-kraj',
        'kraj-vysocina',
        'moravskoslezsky-kraj',
        'olomoucky-kraj',
        'jihomoravsky-kraj',
        'zlinsky-kraj',
    ];

    public const JURISTIC_REGIONS = [
        'Praha' => 1,
        'Karlovy Vary' => 2,
        'Ústí nad Labem' => 3,
        'Liberec' => 4,
        'Plzeň' => 5,
        'Středočeský' => 6,
        'České Budějovice' => 7,
        'Hradec Králové' => 8,
        'Pardubice' => 9,
        'Jihlava' => 10,
        'Ostrava' => 11,
        'Olomouc' => 12,
        'Brno' => 13,
        'Zlín' => 14,
        'Celá ČR' => 1,
        'Nerozhoduje' => 1,
        '' => 1
    ];

    public function __construct(
        private EntityManager $entityManager,
        private Explorer $database,
        private Authenticator $authenticator,
        private User $user,
        private Mailer $mailer,
        private Settings $settings
    ) {
    }

    /**
     * @throws MissingPasswordException
     * @throws AuthenticationException
     */
    public function create(ArrayHash $values): int
    {
        if (!$this->user->isLoggedIn()) {
            $password = Random::generate();
            if ($this->entityManager->getUserRepository()->findOneByEmail($values->email)) {
                throw new UniqueConstraintViolationException();
            }
            $user = new \App\Models\Database\Entity\User($values->email, $password, $values->company);
            $user->setPhone($values->phone);
            $user->setContact($values->contact);
            $this->entityManager->persist($user);
        } else {
            $user = $this->entityManager->getUserRepository()->find($this->user->getId());
        }

        $listing = new Listing();
        $listing->setUser($user)
            ->setTitle($values->title)
            ->setJobtitle($values->jobtitle)
            ->setDescription($values->desc)
            ->setContent($values->content)
            ->setPlace($values->place)
            ->setSalaryFrom($values->no_salary ? 0 : $values->salary_from)
            ->setSalaryTo($values->no_salary ? 0 : $values->salary_to)
            ->setHourly($values->hourly)
            ->setNew(true)
            ->setType($values->type);

        $this->entityManager->persist($listing);
        $this->entityManager->flush();

        if (!$this->user->isLoggedIn()) {
            $this->user->login($user->toIdentity());
            $this->user->setExpiration('14 days');

            if (!$this->user->getIdentity()->verified) {
                $token = $this->authenticator->createVerification($this->user->getId());
                $this->mailer->sendEmail($this->user->getIdentity()->email, intval($this->settings['verificationEmail']), ['token' => $token]);
            }
        }

        return $listing->getId();
    }

    public function createFromScrape(array $values): ?Listing
    {
        $user = $this->database->table('users')->where(['email' => $values['email']])->fetch();

        if (!$user) {
            $user = new \App\Models\Database\Entity\User($values['email'], Random::generate(), $values['company']);
            $user->setEmail($values['email'])
                ->setScraped(new \DateTime())
                ->setCompany($values['company'])
                ->setPhone($values['phone'])
                ->setVerified(true);

            $this->entityManager->persist($user);

            $listing = new Listing();
            $listing->setScraped(new DateTime())
                ->setTitle($values['title'])
                ->setJobtitle($values['jobtitle'])
                ->setDescription(Strings::truncate(strip_tags($values['content']), 120))
                ->setPlace($values['place'])
                ->setContent($values['content'])
                ->setUser($user);

            $this->entityManager->persist($listing);
            $this->entityManager->flush();

            return $listing;
        }

        return null;
    }

    public function edit(ArrayHash $values): void
    {
        $listing = $this->database->table('listings')->get($values->id);

        if (!$listing || $this->user->getId() !== $listing->user_id) {
            throw new InvalidArgumentException();
        }

        $listing->update([
            'title' => $values->title,
            'jobtitle' => $values->jobtitle,
            'desc' => $values->desc,
            'place' => $values->place,
            'salary_from' => $values->no_salary ? 0 : $values->salary_from,
            'salary_to' => $values->no_salary ? 0 : $values->salary_to,
            'hourly' => $values->hourly,
            'content' => $this->normalizeHtml($values->content),
        ]);
    }

    public function checkJuristicId(string $id): bool
    {
        $exist = $this->database->table('juristic_log')->where(['juristic_id' => $id])->fetch();

        if (!$exist) {
            $this->database->table('juristic_log')->insert([
                'juristic_id' => $id,
                'date_time' => new DateTime(),
            ]);
        }

        return (bool) $exist;
    }

    public function getRandom(int $limit = 10): array
    {
        $now = new DateTime();
        $now->sub(new DateInterval('P14D'));

        return $this->database->query('
            SELECT listings.*, users.company FROM listings JOIN users ON listings.user_id = users.id WHERE listings.inserted > ? AND users.verified = 1 ORDER BY RAND() DESC LIMIT ?
        ', $now, $limit)->fetchAll();
    }

    public function addView(int $listing_id): void
    {
        $exists = $this->database->table('listings_stats')->where([
            'listing_id' => $listing_id,
            'date' => date('Y-m-d'),
        ])->fetch();

        if ($exists) {
            $exists->update(['views' => new SqlLiteral('views + 1')]);
        } else {
            $this->database->table('listings_stats')->insert([
                'listing_id' => $listing_id,
                'views' => 1,
                'clicks' => 0,
                'date' => new DateTime(),
            ]);
        }
    }

}
