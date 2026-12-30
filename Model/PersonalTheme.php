<?php

declare(strict_types=1);

namespace Del001\AdminUiColorSwap\Model;

use Del001\AdminUiColorSwap\Model\Theme\Catalog;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Exception\AuthorizationException;
use Magento\Framework\Exception\LocalizedException;

/** The palette chosen by the signed-in administrator; null follows the general theme. */
class PersonalTheme
{
    public const ACL_RESOURCE = 'Del001_AdminUiColorSwap::personal_theme';
    private const COLUMN = 'del001_theme_preset';

    public function __construct(
        private Session $session,
        private AuthorizationInterface $authorization,
        private ResourceConnection $resource
    ) {}

    public function get(): ?string
    {
        $preset = $this->session->getUser()?->getData(self::COLUMN);
        return in_array($preset, Catalog::PRESETS, true) && $this->authorization->isAllowed(self::ACL_RESOURCE)
            ? $preset : null;
    }

    public function save(?string $preset): void
    {
        $user = $this->session->getUser();
        $userId = (int) $user?->getId();
        if ($userId <= 0 || !$this->authorization->isAllowed(self::ACL_RESOURCE)) {
            throw new AuthorizationException(__('You are not allowed to choose a personal theme.'));
        }
        if ($preset !== null && !in_array($preset, Catalog::PRESETS, true)) {
            throw new LocalizedException(__('Select a valid theme palette.'));
        }
        // Update only this column: saving the whole user would run password and email checks.
        $this->resource->getConnection()->update(
            $this->resource->getTableName('admin_user'),
            [self::COLUMN => $preset],
            ['user_id = ?' => $userId]
        );
        // shortcut: other open sessions of this user keep their palette until the next sign-in,
        // read the column on each request if that ever matters.
        $user->setData(self::COLUMN, $preset);
    }
}
