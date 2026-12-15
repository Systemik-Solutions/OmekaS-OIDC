<?php
namespace Oidc\View\Helper;

use Laminas\View\Helper\AbstractHelper;
use Oidc\Module;
use Oidc\Settings as S;
use Omeka\Settings\Settings;

class OidcLoginLink extends AbstractHelper
{
    private $settings;

    public function __construct(Settings $settings)
    {
        $this->settings = $settings;
    }

    public function __invoke(array $options = []): string
    {
        if (!Module::hasAutoloader()) {
            return '';
        }
        $view = $this->getView();
        $url = $view->url('oidc', ['action' => 'login']);
        return $view->partial('common/oidc-login-link', [
            'label' => $options['label'] ?? $this->label(),
            'url' => $url,
            'showLocalLink' => $options['showLocalLink'] ?? false,
        ]);
    }

    public function label(): string
    {
        $default = S::DEFAULTS[S::LOGIN_LABEL];
        $label = $this->settings->get(S::LOGIN_LABEL);

        // Saving the configuration form can store the English default explicitly.
        if (!is_string($label) || trim($label) === '' || $label === $default) {
            return $this->getView()->translate($default);
        }

        return $label;
    }
}
