<?php
/**
 * @author Manuel Aguirre
 */

namespace ManuelAguirre\Bundle\TranslationBundle\Security\Voter;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use function in_array;

/**
 * @author Manuel Aguirre
 */
class ManageTranslationsVoter extends Voter
{
    const MANAGE_TRANSLATIONS = 'manage_translations';

    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private RequestStack $requestStack,
        private string $securityRole,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->supportsAttribute($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        return $this->authorizationChecker->isGranted($this->securityRole) || $this->isLocalServer();
    }

    public function supportsAttribute(string $attribute): bool
    {
        return self::MANAGE_TRANSLATIONS === $attribute;
    }

    public function supportsType(string $subjectType): bool
    {
        return 'null' == $subjectType;
    }

    private function isLocalServer(): bool
    {
        $ip = $this->requestStack->getCurrentRequest()->getClientIp();

        return in_array($ip, ['127.0.0.1', 'fe80::1', '::1']);
    }
}