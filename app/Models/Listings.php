<?php

namespace App\Models;

use Nette\Database\Explorer;
use Nette\Database\SqlLiteral;
use Nette\Database\Table\ActiveRow;
use Nette\InvalidArgumentException;
use Nette\Security\AuthenticationException;
use Nette\Security\User;
use Nette\SmartObject;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;
use Nette\Utils\Random;
use Nette\Utils\Strings;
use stringEncode\Exception;
use Tracy\Debugger;

final class Listings
{
    use SmartObject;

    const REGIONS = [1 => "Hlavní město Praha", "Karlovarský kraj", "Ústecký kraj", "Liberecký kraj", "Plzeňský kraj", "Středočeský kraj", "Jihočeský kraj", "Královehradecký kraj", "Pardubický kraj", "kraj Vysočina", "Moravskoslezský kraj", "Olomoucký kraj", "Jihomoravský kraj", "Zlínský kraj"];

    const REGIONS_TRANSFORMED = [1 => 'hlavni-mesto-praha', 'karlovarsky-kraj', 'ustecky-kraj', 'liberecky-kraj', 'plzensky-kraj', 'stredocesky-kraj', 'jihocesky-kraj', 'kralovehradecky-kraj', 'pardubicky-kraj', 'kraj-vysocina', 'moravskoslezsky-kraj', 'olomoucky-kraj', 'jihomoravsky-kraj', 'zlinsky-kraj'];

    const JURISTIC_REGIONS = ['Praha' => 1, 'Karlovy Vary' => 2, 'Ústí nad Labem' => 3, 'Liberec' => 4, 'Plzeň' => 5, 'Středočeský' => 6, 'České Budějovice' => 7, 'Hradec Králové' => 8, 'Pardubice' => 9, 'Jihlava' => 10, 'Ostrava' => 11, 'Olomouc' => 12, 'Brno' => 13, 'Zlín' => 14];

    public function __construct(
        private Explorer $database,
        private Authenticator $authenticator,
        private User $user,
        private Mailer $mailer,
        private Settings $settings
    ) {

    }

    /**
     * @param ArrayHash $values
     * @return int
     * @throws MissingPasswordException
     * @throws AuthenticationException
     */
    public function create(ArrayHash $values): int
    {
        if ($this->user->isLoggedIn()) {
            $user_id = $this->user->getId();
        } else {
            $password = Random::generate();
            $user_id = $this->authenticator->createUser($values->email, $password, $values->company, $values->phone, $values->contact);
        }

        $id = $this->database->table('listings')->insert([
            'user_id' => $user_id,
            'title' => $values->title,
            'jobtitle' => $values->jobtitle,
            'desc' => $values->desc,
            'place' => $values->place,
            'salary_from' => $values->no_salary ? 0 : $values->salary_from,
            'salary_to' => $values->no_salary ? 0 : $values->salary_to,
            'hourly' => $values->hourly,
            'content' => $this->normalizeHtml($values->content),
            'new' => 1
        ])->getPrimary();

        if (!$this->user->isLoggedIn()) {
            $this->user->login($values->email, $password);
            $this->user->setExpiration('14 days');

            if (!$this->user->getIdentity()->verified) {
                $token = $this->authenticator->createVerification($this->user->getId());

                $this->mailer->sendEmail($this->user->getIdentity()->email, intval($this->settings['verificationEmail']), ['token' => $token]);
            }

            throw new MissingPasswordException();
        }

        return $id;
    }

    public function createFromScrape(array $values) : ?ActiveRow
    {
        $user = $this->database->table('users')->where(['email' => $values['email']])->fetch();

        if (!$user) {
            $user = $this->database->table('users')->insert([
                'email' => $values['email'],
                'scraped' => new DateTime(),
                'registered' => new DateTime(),
                'company' => $values['company'],
                'phone' => $values['phone'],
                'verified' => 1
            ]);

            $token = Random::generate(32);

            while ($this->database->table('listings')->where('token', $token)->fetch()) {
                $token = Random::generate(32);
            }

            $listing = $this->database->table('listings')->insert([
                'scraped' => new DateTime(),
                'inserted' => new DateTime(),
                'title' => $values['title'],
                'jobtitle' => $values['jobtitle'],
                'desc' => Strings::truncate(strip_tags($values['content']), 120),
                'place' => $values['place'],
                'content' => $values['content'],
                'user_id' => $user->id,
                'token' => $token
            ]);

            return $listing;
        }

        return null;
    }

    public function promote(int $id) : void
    {
        $date = new DateTime();
        $date->add(new \DateInterval('P30D'));

        $this->database->table('listings')->get($id)->update([
            'promoted' => $date
        ]);
    }

    /**
     * @param ArrayHash $values
     */
    public function edit(ArrayHash $values) : void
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
            'content' => $this->normalizeHtml($values->content)
        ]);
    }

    public function checkJuristicId(string $id) : bool
    {
        $exist = $this->database->table('juristic_log')->where(['juristic_id' => $id])->fetch();

        if (!$exist) {
            $this->database->table('juristic_log')->insert([
                'juristic_id' => $id,
                'date_time' => new DateTime()
            ]);

            return true;
        }

        return false;
    }

    private function normalizeHtml(string $input) : string
    {
        $html = new \DOMDocument('5.0', 'utf-8');
        $html->loadHtml(mb_convert_encoding(strip_tags($input, '<p><ul><ol><li><i><b><strong><em><br>'), 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $xpath = new \DOMXPath($html);
        $nodes = $xpath->query('//@*');

        foreach ($nodes as $node) {
            if ($node->nodeName !== 'style') {
                $node->parentNode->removeAttribute($node->nodeName);
            }
        }

        return $html->saveHtml();
    }

    public function getOffices(string $letter = '') : array
    {
        if ($letter === '') {
            return $this->database->table('offices')->order('name')->fetchAll();
        }

        return $this->database->table('offices')->where('LOWER(name) LIKE ?', "$letter%")->order('name')->fetchAll();
    }

    public function getOffice(int $ic) : ?array
    {
        $office = $this->database->table('offices')->where('ic', $ic)->fetch();

        if (!$office) {
            return null;
        }

        $users = $this->database->table('users')->where('ic', $ic)->fetchPairs('id', 'id');
        $listings = $this->database->table('listings')->where('user_id IN ?', $users)->fetchAll();

        return [$office, $listings];
    }

    public function getPremium() : array
    {
        return $this->database->query("
            SELECT DISTINCT listings.*, users.company, users.image FROM listings JOIN users ON listings.user_id = users.id 
            WHERE users.verified = 1 AND listings.promoted > ?
            ORDER BY RAND() DESC LIMIT ?
        ", new DateTime(), 4)->fetchAll();
    }

    /**
     * @param int $limit
     * @param int $offset
     * @param string $region
     * @param string $order
     * @return array
     */
    public function getList(int $limit, int $offset, string $region, string $order = 'inserted DESC') : array
    {
        if ($region !== 'cr') {
            return $this->database->query("
                SELECT listings.*, users.company, users.image FROM listings JOIN users ON listings.user_id = users.id 
                WHERE users.verified = 1 AND place = ?
                ORDER BY listings.promoted DESC, listings.scraped ASC, ? LIMIT ? OFFSET ?
            ", $this->reverseSearch($region), new SqlLiteral($order), $limit, $offset)->fetchAll();
        } else {
            return $this->database->query("
                SELECT listings.*, users.company, users.image FROM listings JOIN users ON listings.user_id = users.id 
                WHERE users.verified = 1
                ORDER BY listings.promoted DESC, listings.scraped ASC, ? LIMIT ? OFFSET ?
            ", new SqlLiteral($order), $limit, $offset)->fetchAll();
        }
    }

    public function getAll(bool $promoted, bool $scraped)
    {
        $where = [];

        if ($promoted) {
            $where[] = 'promoted IS NOT NULL';
        }

        if ($scraped) {
            $where[] = 'scraped IS NOT NULL';
        }

        return $this->database->table('listings')
            ->where($where)
            ->order('inserted DESC');
    }

    private function reverseSearch(string $webalized) : string
    {
        $id = array_search($webalized, self::REGIONS_TRANSFORMED);

        return self::REGIONS[$id] ?? 'Hlavní město Praha';
    }

    public function getRandom(int $limit = 10) : array
    {
        $now = new DateTime();
        $now->sub(new \DateInterval('P14D'));

        return $this->database->query("
            SELECT listings.*, users.company FROM listings JOIN users ON listings.user_id = users.id WHERE listings.inserted > ? AND users.verified = 1 ORDER BY RAND() DESC LIMIT ?
        ", $now, $limit)->fetchAll();
    }

    public function getTop() : array
    {
        return $this->database->query("
            SELECT listings.*, users.company FROM listings JOIN users ON listings.user_id = users.id 
            WHERE users.paid != 0 AND users.expiration >= ? 
            ORDER BY users.expiration DESC
        ", new DateTime())->fetchAll();
    }

    public function getTotalCount(?string $region) : int
    {
        $date = new DateTime();
        $date->sub(new \DateInterval('P14D'));

        if ($region !== 'cr') {
            return $this->database->query("
                SELECT COUNT(*) FROM listings JOIN users ON listings.user_id = users.id WHERE users.verified = 1 AND place = ?
            ", $this->reverseSearch($region))->fetchField();
        } else {
            return $this->database->query("
                SELECT COUNT(*) FROM listings JOIN users ON listings.user_id = users.id WHERE users.verified = 1
            ")->fetchField();
        }
    }

    public function getUserListings(?int $user_id = null) : array
    {
        $all = $this->getList(100000, 0, 'cr', 'inserted DESC');

        if ($user_id === null) {
            $listings = $this->database->table('listings')->where('user_id', $this->user->getId())->order('inserted DESC');
        } else {
            $listings = $this->database->table('listings')->where('user_id', $user_id)->order('inserted DESC');
        }

        $yesterday = new DateTime();
        $three = new DateTime();
        $three->sub(new \DateInterval('P3D'));
        $seven = new DateTime();
        $seven->sub(new \DateInterval('P7D'));

        $result = [];
        foreach ($listings as $item) {
            $result[$item->id] = $item->toArray();

            $result[$item->id]['stats'] = [
                'total' => [$item->related('listings_stats')->sum('views'), $item->related('listings_stats')->sum('clicks')],
                '48h' => [$item->related('listings_stats')->where('date >= ?', $yesterday->format('Y-m-d'))->sum('views'), $item->related('listings_stats')->where('date >= ?', $yesterday->format('Y-m-d'))->sum('clicks')],
                '3d' => [$item->related('listings_stats')->where('date >= ?', $three->format('Y-m-d'))->sum('views'), $item->related('listings_stats')->where('date >= ?', $three->format('Y-m-d'))->sum('clicks')],
                '7d' => [$item->related('listings_stats')->where('date >= ?', $seven->format('Y-m-d'))->sum('views'), $item->related('listings_stats')->where('date >= ?', $seven->format('Y-m-d'))->sum('clicks')],
            ];

            $result[$item->id]['stats']['48hpaid'] = [self::estimate($result[$item->id]['stats']['48h'][0], 2.5, 25), self::estimate($result[$item->id]['stats']['48h'][1], 2.5, 10)];
            $result[$item->id]['stats']['3dpaid'] = [self::estimate($result[$item->id]['stats']['3d'][0], 3, 60), self::estimate($result[$item->id]['stats']['3d'][1], 3, 31)];
            $result[$item->id]['stats']['7dpaid'] = [self::estimate($result[$item->id]['stats']['7d'][0], 3.5, 115), self::estimate($result[$item->id]['stats']['7d'][1], 3.5, 59)];

            $result[$item->id]['stats']['48hpremium'] = [self::estimate($result[$item->id]['stats']['48h'][0], 4.5, 25), self::estimate($result[$item->id]['stats']['48h'][1], 4.5, 10)];
            $result[$item->id]['stats']['3dpremium'] = [self::estimate($result[$item->id]['stats']['3d'][0], 5, 60), self::estimate($result[$item->id]['stats']['3d'][1], 5, 31)];
            $result[$item->id]['stats']['7dpremium'] = [self::estimate($result[$item->id]['stats']['7d'][0], 5.5, 115), self::estimate($result[$item->id]['stats']['7d'][1], 5.5, 59)];

            $result[$item->id] = ArrayHash::from($result[$item->id]);
            $result[$item->id]['invoice'] = $item->related('invoices')->where('payment_id', 0)->order('created DESC')->fetch();

            $result[$item->id]['position'] = 0;

            foreach ($all as $position => $listing) {
                if ($listing->id === $item->id) {
                    $result[$item->id]['position'] = $position + 1;
                }
            }
        }

        return $result;
    }

    /**
     * @param int $base
     * @param float $coef
     * @param int $minimum
     * @return int
     */
    private static function estimate(int $base, float $coef, int $minimum) : int
    {
        if ($base <= $minimum) {
            $base = rand($minimum * 2, $minimum * 5);
        }

        return round($base * $coef);
    }

    public function get(int $id) : ActiveRow
    {
        $item = $this->database->table('listings')->get($id);

        if (!$item) {
            throw new \Exception('Record not found');
        }

        $this->addClick($id);

        return $item;
    }

    public function getByToken(string $token) : ?ActiveRow
    {
        return $this->database->table('listings')->where('token', $token)->fetch();
    }

    /**
     * @param int $listing_id
     */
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

    /**
     * @param int $listing_id
     */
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

    /**
     * @param int $id
     */
    public function delete(int $id) : void
    {
        $this->database->table('listings')->where([
            'id' => $id,
            'user_id' => $this->user->getId()
        ])->delete();
    }
}