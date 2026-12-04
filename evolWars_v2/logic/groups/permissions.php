<?php
require_once 'includes/auth/authorization.php';
require_once 'bd/groups/MembershipDAO.php';

function groupRank(userM $user, teamM|squadM $group, MembershipDAO $members): int
{
	if (isSuperAdmin($user)) return 4;
	$ranks = [null => 0, 'member' => 1, 'war-arranger' => 2, 'admin' => 3, 'owner' => 4];
	$scope = $group instanceof teamM ? 'teams' : 'squads';
	$rank = $ranks[$members->role($user->getId(), $scope, $group->getId())];
	if ($group instanceof squadM && $group->getTeam() !== null) {
		$team = (new teamDAO(databaseConnection()))->find($group->getTeam());
		if ($team instanceof teamM && !$team->getBaja()) {
			$inherited = $ranks[$members->role($user->getId(), 'teams', $team->getId())];
			if ($inherited >= 3) $rank = max($rank, $inherited);
		}
	}
	return $rank;
}
