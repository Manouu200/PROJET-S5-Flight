<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthorizationService;
use App\Service\CustomerService;
use App\Service\OrderService;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;

class CustomerController
{
    /** @var Engine */
    private $app;

    /** @var CustomerService */
    private $customers;

    /** @var OrderService */
    private $orders;

    /** @var Session */
    private $session;

    /** @var AuthorizationService */
    private $auth;

    public function __construct(
        Engine $app,
        CustomerService $customers,
        OrderService $orders,
        Session $session,
        AuthorizationService $auth
    ) {
        $this->app = $app;
        $this->customers = $customers;
        $this->orders = $orders;
        $this->session = $session;
        $this->auth = $auth;
    }

    public function dashboard(): void
    {
        $this->renderPage('welcome', [], 'Tableau de bord');
    }

    public function newOrder(): void
    {
        $this->renderPage('order-form', [
            'products' => $this->orders->availableProducts(),
            'errors' => [],
            'values' => ['full_name' => '', 'phone' => '', 'address' => ''],
            'quantities' => [],
            'csrf_token' => $this->csrfToken(),
        ], 'Nouvelle commande');
    }

    public function storeOrder(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        $values = [
            'full_name' => trim((string) ($data->full_name ?? '')),
            'phone' => trim((string) ($data->phone ?? '')),
            'address' => trim((string) ($data->address ?? '')),
        ];
        $submittedQuantities = $data->quantities ?? [];
        if ($submittedQuantities instanceof Collection) {
            $submittedQuantities = $submittedQuantities->jsonSerialize();
        }
        if (!is_array($submittedQuantities)) {
            $submittedQuantities = [];
        }
        $userId = $this->session->get('user_id');
        $result = $this->orders->create(
            $values['full_name'],
            $values['phone'],
            $values['address'],
            $submittedQuantities,
            is_numeric($userId) ? (int) $userId : 0
        );
        if ($result['errors'] !== [] || $result['order_id'] === null) {
            $this->renderPage('order-form', [
                'products' => $this->orders->availableProducts(),
                'errors' => $result['errors'],
                'values' => $values,
                'quantities' => $submittedQuantities,
                'csrf_token' => $this->csrfToken(),
            ], 'Nouvelle commande');
            return;
        }

        $this->setFlash('Commande n°' . $result['order_id'] . ' enregistrée pour ' . $values['full_name'] . '.');
        $this->app->redirect('/employe/commandes/' . (int) $result['order_id']);
    }

    public function redirectGestionnaire(): void
    {
        $this->app->redirect('/gestionaire');
    }

    public function clients(): void
    {
        $clients = $this->customers->all();
        $totalClients = count($clients);
        $pageCount = max(1, (int) ceil($totalClients / 6));
        $requestedPage = (int) ($this->app->request()->query->page ?? 1);
        $page = min(max(1, $requestedPage), $pageCount);
        $clients = array_slice($clients, ($page - 1) * 6, 6);
        $purchaseCounts = [];
        foreach ($clients as $customer) {
            $purchaseCounts[(int) $customer->id_customer] = count($this->customers->ordersFor((int) $customer->id_customer));
        }
        $this->renderPage('client', [
            'clients' => $clients,
            'purchase_counts' => $purchaseCounts,
            'total_clients' => $totalClients,
            'page' => $page,
            'page_count' => $pageCount,
            'csrf_token' => $this->csrfToken(),
        ], 'Clients');
    }

    public function newClient(): void
    {
        $this->renderPage('client-form', [
            'errors' => [],
            'values' => [],
            'csrf_token' => $this->csrfToken(),
            'is_edit' => false,
            'client_id' => null,
        ], 'Nouveau client');
    }

    public function storeClient(): void
    {
        $data = $this->app->request()->data;
        $submittedToken = (string) ($data->csrf_token ?? '');
        if (!$this->isValidCsrfToken($submittedToken)) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }
        $values = [
            'full_name' => trim((string) ($data->full_name ?? '')),
            'phone' => trim((string) ($data->phone ?? '')),
            'address' => trim((string) ($data->address ?? '')),
        ];
        $errors = [];
        if ($values['full_name'] === '') {
            $errors[] = 'Le nom est obligatoire.';
        }
        if ($values['phone'] === '') {
            $errors[] = 'Le téléphone est obligatoire.';
        }
        if ($errors === [] && $this->customers->identityExists($values['full_name'], $values['phone'])) {
            $errors[] = 'Un client portant déjà ce nom et ce numéro existe.';
        }

        if ($errors !== []) {
            $this->renderPage('client-form', [
                'errors' => $errors,
                'values' => $values,
                'csrf_token' => $this->csrfToken(),
                'is_edit' => false,
                'client_id' => null,
            ], 'Nouveau client');
            return;
        }

        $customer = $this->customers->create($values['full_name'], $values['phone'], $values['address']);
        $this->setFlash('Client créé avec succès.');
        $this->app->redirect('/' . $this->section() . '/clients/' . (int) $customer->id_customer);
    }

    private function setFlash(string $message, string $type = 'success'): void
    {
        $this->session->set('customer_flash_message', $message);
        $this->session->set('customer_flash_type', $type);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('customer_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('customer_csrf_token', $token);
        }
        return $token;
    }

    private function isValidCsrfToken(string $submittedToken): bool
    {
        $expectedToken = $this->session->get('customer_csrf_token');
        return is_string($expectedToken)
            && $expectedToken !== ''
            && hash_equals($expectedToken, $submittedToken);
    }

    public function editClient(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $customer = $this->customers->find((int) $id);
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->renderPage('client-form', [
            'errors' => [],
            'values' => [
                'full_name' => (string) $customer->full_name,
                'phone' => (string) ($customer->phone ?? ''),
                'address' => (string) ($customer->address ?? ''),
            ],
            'csrf_token' => $this->csrfToken(),
            'is_edit' => true,
            'client_id' => (int) $customer->id_customer,
        ], 'Modifier le client');
    }

    public function updateClient(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $values = [
            'full_name' => trim((string) ($data->full_name ?? '')),
            'phone' => trim((string) ($data->phone ?? '')),
            'address' => trim((string) ($data->address ?? '')),
        ];
        $errors = [];
        if ($values['full_name'] === '') {
            $errors[] = 'Le nom est obligatoire.';
        }
        if ($values['phone'] === '') {
            $errors[] = 'Le téléphone est obligatoire.';
        }
        if ($errors === [] && $this->customers->identityExists($values['full_name'], $values['phone'], (int) $id)) {
            $errors[] = 'Un client portant déjà ce nom et ce numéro existe.';
        }
        if ($errors !== []) {
            $this->renderPage('client-form', [
                'errors' => $errors,
                'values' => $values,
                'csrf_token' => $this->csrfToken(),
                'is_edit' => true,
                'client_id' => (int) $id,
            ], 'Modifier le client');
            return;
        }

        if ($this->customers->update((int) $id, $values['full_name'], $values['phone'], $values['address']) === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $this->setFlash('Client modifié avec succès.');
        $this->app->redirect('/' . $this->section() . '/clients/' . (int) $id);
    }

    public function deleteClient(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->customers->delete((int) $id)) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $this->setFlash('Client supprimé avec succès.');
        $this->app->redirect('/' . $this->section() . '/clients');
    }

    public function detail(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $customer = $this->customers->find((int) $id);
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $orders = $this->customers->ordersFor((int) $id);
        $this->renderPage('client-detail', [
            'customer' => $customer,
            'orders' => $orders,
            'status_labels' => $this->customers->orderStatusLabels(),
        ], 'Détail client');
    }

    /** @param array<string, mixed> $data */
    private function renderPage(string $view, array $data, string $title): void
    {
        $section = $this->section();
        $roleLabel = $this->roleLabel($section);
        $rawUserName = $this->session->get('user_name');
        $userName = is_string($rawUserName) && $rawUserName !== '' ? $rawUserName : $roleLabel;
        $rawRole = $this->app->get('auth.role');
        if (!is_string($rawRole) || $rawRole === '') {
            $rawRole = $this->session->get('user_role');
        }
        $permissions = is_string($rawRole) && $rawRole !== '' ? $this->auth->rolePermissions($rawRole) : [];
        $cspNonce = (string) ($this->app->get('csp_nonce') ?? '');

        $data['base_url'] = (string) ($this->app->get('flight.base_url') ?? '/');
        $data['section'] = $section;
        $data['role_label'] = $roleLabel;
        $data['user_name'] = $userName;
        $data['permissions'] = $permissions;
        $data['title'] = $title;
        $flashMessage = $this->session->get('customer_flash_message');
        $flashType = $this->session->get('customer_flash_type');
        $data['flash_message'] = is_string($flashMessage) ? $flashMessage : '';
        $data['flash_type'] = is_string($flashType) ? $flashType : 'success';
        $this->session->set('customer_flash_message', null);
        $this->session->set('customer_flash_type', null);
        if (Request::getHeader('X-Requested-With') === 'XMLHttpRequest') {
            ob_start();
            $this->app->render($section . '/page/' . $view, $data);
            $html = (string) ob_get_clean();
            if ($data['flash_message'] !== '') {
                $html = '<p class="notice notice-' . htmlspecialchars((string) $data['flash_type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" role="status">' . htmlspecialchars((string) $data['flash_message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' . $html;
            }
            $this->app->halt(200, $html);
            return;
        }

        ob_start();
        $this->app->render($section . '/page/' . $view, $data);
        $content = (string) ob_get_clean();
        if ($data['flash_message'] !== '') {
            $content = '<p class="notice notice-' . htmlspecialchars((string) $data['flash_type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" role="status">' . htmlspecialchars((string) $data['flash_message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' . $content;
        }
        $this->app->render($section . '/layout', [
            'base_url' => $data['base_url'],
            'section' => $section,
            'role_label' => $roleLabel,
            'user_name' => $userName,
            'csp_nonce' => $cspNonce,
            'content' => $content,
            'title' => $title,
            'active_page' => $view === 'welcome' ? 'dashboard' : ($view === 'order-form' ? 'new-order' : 'clients'),
        ]);
    }

    private function roleLabel(string $section): string
    {
        if ($section === 'administrateur') {
            return 'Administrateur';
        }
        if ($section === 'gestionaire') {
            return 'Gestionnaire';
        }
        return 'Employé';
    }

    private function section(): string
    {
        $path = (string) $this->app->request()->url;
        if (strpos($path, '/gestionaire') === 0) {
            return 'gestionaire';
        }
        if (strpos($path, '/administrateur') === 0) {
            return 'administrateur';
        }
        return 'employe';
    }
}
