<?php

namespace App\Models;

use Nette\Database\Context;
use Nette\Database\SqlLiteral;
use Nette\Database\Table\ActiveRow;
use Nette\Database\Table\Selection;
use Nette\Security\User;
use Nette\SmartObject;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;
use Nette\Utils\Random;

final class Listings
{

    use SmartObject;

    /** @var Context */
    private $database;

    /** @var Authenticator */
    private $authenticator;

    /** @var User */
    private $user;

    /** @var Mailer */
    private $mailer;

    /** @var Settings */
    private $settings;

    const REGIONS = ["Hlavní město Praha", "Karlovarský kraj", "Ústecký kraj", "Liberecký kraj", "Plzeňský kraj", "Středočeský kraj", "Jihočeský kraj", "Královehradecký kraj", "Pardubický kraj", "kraj Vysočina", "Moravskoslezský kraj", "Olomoucký kraj", "Jihomoravský kraj", "Zlínský kraj"];

    public function __construct(Context $database, Authenticator $authenticator, User $user, Mailer $mailer, Settings $settings)
    {
        $this->database = $database;
        $this->authenticator = $authenticator;
        $this->user = $user;
        $this->mailer = $mailer;
        $this->settings = $settings;
    }

    /**
     * @param ArrayHash $values
     * @return int
     * @throws MissingPasswordException
     * @throws \Nette\Security\AuthenticationException
     */
    public function create(ArrayHash $values): int
    {
        if ($this->user->isLoggedIn()) {
            $user_id = $this->user->getId();
        } else {
            $password = Random::generate();
            $user_id = $this->authenticator->createUser($values->email, $password, $values->company, $values->phone);
        }

        $id = $this->database->table('listings')->insert([
            'user_id' => $user_id,
            'title' => $values->title,
            'jobtitle' => $values->jobtitle,
            'desc' => $values->desc,
            'place' => $values->place,
            'salary_from' => $values->salary_from,
            'salary_to' => $values->salary_to,
            'content' => $values->content
        ])->getPrimary();

        if (!$this->user->isLoggedIn()) {
            $this->user->login($values->email, $password);
            $this->user->setExpiration('14 days');
            throw new MissingPasswordException();
        }

        if (!$this->user->getIdentity()->verified) {
            $token = $this->authenticator->createVerification($this->user->getId());

            $this->mailer->sendEmail($this->user->getIdentity()->email, $this->settings['verificationEmail'], ['token' => $token]);
        }

        return $id;
    }

    public function getList(int $limit, int $offset, ?int $region, string $order = 'inserted DESC') : array
    {
        if ($region !== null) {
            return $this->database->query("
                SELECT listings.* FROM listings JOIN users ON listings.user_id = users.id WHERE users.verified = 1 AND place = ? ORDER BY ? LIMIT ? OFFSET ?
            ", self::REGIONS[$region], new SqlLiteral($order), $limit, $offset)->fetchAll();
        } else {
            return $this->database->query("
                SELECT listings.* FROM listings JOIN users ON listings.user_id = users.id WHERE users.verified = 1 ORDER BY ? LIMIT ? OFFSET ?
            ", new SqlLiteral($order), $limit, $offset)->fetchAll();        }
    }

    public function getTop() : array
    {
        return $this->database->query("
            SELECT listings.*, users.company FROM listings JOIN users ON listings.user_id = users.id WHERE users.paid != 0 ORDER BY RAND() LIMIT 10
        ")->fetchAll();
    }

    public function getTotalCount() : int
    {
        return $this->database->query("
            SELECT COUNT(*) FROM listings JOIN users ON listings.user_id = users.id WHERE users.verified = 1
        ")->fetchField();
    }

    public function getUserListings() : array
    {
        $listings = $this->database->table('listings')->where('user_id', $this->user->getId())->order('inserted DESC');

        $yesterday = new DateTime();
        $three = new DateTime();
        $three->sub(new \DateInterval('P3D'));
        $seven = new DateTime();
        $seven->sub(new \DateInterval('P7D'));

        $result = [];
        foreach ($listings as $item) {
            $result[$item->id] = ArrayHash::from($item->toArray());

            $result[$item->id]['stats'] = [
                'total' => [$item->related('listings_stats')->sum('views'), $item->related('listings_stats')->sum('clicks')],
                '48h' => [$item->related('listings_stats')->where('date >= ?', $yesterday->format('Y-m-d'))->sum('views'), $item->related('listings_stats')->where('date >= ?', $yesterday->format('Y-m-d'))->sum('clicks')],
                '3d' => [$item->related('listings_stats')->where('date >= ?', $three->format('Y-m-d'))->sum('views'), $item->related('listings_stats')->where('date >= ?', $three->format('Y-m-d'))->sum('clicks')],
                '7d' => [$item->related('listings_stats')->where('date >= ?', $seven->format('Y-m-d'))->sum('views'), $item->related('listings_stats')->where('date >= ?', $seven->format('Y-m-d'))->sum('clicks')]
            ];
        }

        return $result;
    }

    public function get(int $id) : ?ActiveRow
    {
        $this->addClick($id);
        return $this->database->table('listings')->get($id);
    }

    public function addView(int $listing_id) : void
    {
        $exists = $this->database->table('listings_stats')->where([
            'listing_id' => $listing_id,
            'date' => date('Y-m-d')
        ])->fetch();

        if ($exists) {
            $exists->update(['views' => new SqlLiteral('views + 1')]);
        } else {
            $this->database->table('listings_stats')->insert([
                'listing_id' => $listing_id,
                'views' => 1,
                'clicks' => 0,
                'date' => new DateTime()
            ]);
        }
    }

    public function addClick(int $listing_id) : void
    {
        $exists = $this->database->table('listings_stats')->where([
            'listing_id' => $listing_id,
            'date' => date('Y-m-d')
        ])->fetch();

        if ($exists) {
            $exists->update(['clicks' => new SqlLiteral('clicks + 1')]);
        } else {
            $this->database->table('listings_stats')->insert([
                'listing_id' => $listing_id,
                'views' => 1,
                'clicks' => 1,
                'date' => new DateTime()
            ]);
        }
    }

    public function delete(int $id) : void
    {
        $this->database->table('listings')->where([
            'id' => $id,
            'user_id' => $this->user->getId()
        ])->delete();
    }
}