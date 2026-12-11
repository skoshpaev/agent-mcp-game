<?php

declare(strict_types=1);

namespace App\Application\Scenario;

use App\Entity\Colony;
use App\Entity\Colonist;
use App\Enum\ColonistProfession;
use InvalidArgumentException;

final class InitialColonistRoster
{
    private const PROFILES = [
        [
            'key' => 'ava-chen',
            'name' => 'Ava Chen',
            'profile' => 'Patient biologist who is methodical about crop trials and seed storage.',
            'backstory' => 'Ava managed a seed bank at an orbital agriculture station before volunteering for the first settlement mission.',
            'profession' => ColonistProfession::BIOLOGIST,
            'psychologicalCondition' => 83,
        ],
        [
            'key' => 'malik-ortiz',
            'name' => 'Malik Ortiz',
            'profile' => 'Practical engineer who specializes in power systems and fault isolation.',
            'backstory' => 'Malik repaired solar arrays on remote weather satellites and joined the expedition to build a permanent power network.',
            'profession' => ColonistProfession::ENGINEER,
            'psychologicalCondition' => 72,
        ],
        [
            'key' => 'ines-navarro',
            'name' => 'Ines Navarro',
            'profile' => 'Steady medic with experience in emergency care and long-duration missions.',
            'backstory' => 'Ines ran the infirmary on a research vessel and trained the crew to handle medical emergencies far from Earth.',
            'profession' => ColonistProfession::MEDIC,
            'psychologicalCondition' => 88,
        ],
        [
            'key' => 'kenji-watanabe',
            'name' => 'Kenji Watanabe',
            'profile' => 'Resourceful worker who is comfortable with outdoor maintenance and heavy equipment.',
            'backstory' => 'Kenji maintained remote mining equipment in the Atacama Desert and signed on to keep the settlement operational.',
            'profession' => ColonistProfession::WORKER,
            'psychologicalCondition' => 75,
        ],
        [
            'key' => 'sara-okafor',
            'name' => 'Sara Okafor',
            'profile' => 'Inventive engineer who is skilled at converting scarce materials into reliable machinery.',
            'backstory' => 'Sara designed compact industrial equipment for polar stations and wants to prove that a small colony can be self-sufficient.',
            'profession' => ColonistProfession::ENGINEER,
            'psychologicalCondition' => 66,
        ],
        [
            'key' => 'luca-moretti',
            'name' => 'Luca Moretti',
            'profile' => 'Observant guard who stays calm during alarms and keeps careful watch logs.',
            'backstory' => 'Luca coordinated safety teams at a remote launch facility before accepting a security post on the colony mission.',
            'profession' => ColonistProfession::GUARD,
            'psychologicalCondition' => 62,
        ],
        [
            'key' => 'amina-bekker',
            'name' => 'Amina Bekker',
            'profile' => 'Curious biologist focused on resilient plants and practical food production.',
            'backstory' => 'Amina bred drought-resistant crops for arid regions and brought a collection of tested growing protocols to the mission.',
            'profession' => ColonistProfession::BIOLOGIST,
            'psychologicalCondition' => 79,
        ],
        [
            'key' => 'noah-patel',
            'name' => 'Noah Patel',
            'profile' => 'Patient roboticist who builds dependable machines and documents every repair.',
            'backstory' => 'Noah maintained autonomous cargo vehicles in Antarctic field camps and joined to develop the colony robotics workshop.',
            'profession' => ColonistProfession::ROBOTICIST,
            'psychologicalCondition' => 71,
        ],
        [
            'key' => 'yara-haddad',
            'name' => 'Yara Haddad',
            'profile' => 'Adaptable worker who enjoys organizing supplies and teaching practical skills.',
            'backstory' => 'Yara coordinated relief stores after regional floods and learned to make limited supplies last through long disruptions.',
            'profession' => ColonistProfession::WORKER,
            'psychologicalCondition' => 84,
        ],
        [
            'key' => 'elena-popov',
            'name' => 'Elena Popov',
            'profile' => 'Thoughtful medic who is attentive to both physical recovery and crew stress.',
            'backstory' => 'Elena served on a polar research crew where she supported isolated teams through winter medical emergencies.',
            'profession' => ColonistProfession::MEDIC,
            'psychologicalCondition' => 73,
        ],
        [
            'key' => 'tomas-silva',
            'name' => 'Tomas Silva',
            'profile' => 'Dependable guard with strong navigation and emergency-response skills.',
            'backstory' => 'Tomas guided equipment teams across remote terrain and volunteered to protect the settlement during surface operations.',
            'profession' => ColonistProfession::GUARD,
            'psychologicalCondition' => 68,
        ],
        [
            'key' => 'mira-sato',
            'name' => 'Mira Sato',
            'profile' => 'Creative roboticist who can improvise repairs when standard parts are unavailable.',
            'backstory' => 'Mira built autonomous inspection rovers for a lunar test site and hopes to expand their use on a living colony.',
            'profession' => ColonistProfession::ROBOTICIST,
            'psychologicalCondition' => 77,
        ],
    ];

    /** @return list<Colonist> */
    public function create(Colony $colony, int $population): array
    {
        if ($population < 0 || $population > count(self::PROFILES)) {
            throw new InvalidArgumentException(sprintf('The initial colonist roster supports populations from 0 to %d.', count(self::PROFILES)));
        }

        $colonists = [];

        foreach (array_slice(self::PROFILES, 0, $population) as $profile) {
            $colonists[] = new Colonist(
                $colony,
                $profile['key'],
                $profile['name'],
                $profile['profile'],
                $profile['backstory'],
                $profile['profession'],
                psychologicalCondition: $profile['psychologicalCondition'],
            );
        }

        return $colonists;
    }
}
