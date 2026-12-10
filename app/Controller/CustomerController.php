<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthorizationService;
use App\Service\CustomerService;
use App\Service\WorkspaceService;
use flight\Engine;
use flight\net\Request;
use flight\Session;

class CustomerController
{
    /** @var Engine */
    private $app;

    /** @var CustomerService */
    private $customers;

    /** @var Session */
    private $session;

    /** @var AuthorizationService */
    private $auth;

    /** @var WorkspaceService */
    private $workspace;

    public function __construct(
        Engine $app,
        CustomerService $customers,
        Session $session,
        AuthorizationService $auth,
        WorkspaceService $workspace
    ) {
        $this->app = $app;
        $this->customers = $customers;
        $this->session = $session;
        $this->auth = $auth;
        $this->workspace = $workspace;
    }

    public function dashboard(): void
    {
        $section = $this->section();
        $userId = $this->sessionUserId();
        if ($section === 'gestionaire') {
            $data = $this->workspace->managerSummary();
            $this->renderPage('welcome', $data, 'Tableau de bord');
            return;
        }

        $data = ['summary' => $this->workspace->employeeSummary($userId)];
        $orders = $this->workspace->orders($userId);
        $data['next_order'] = $orders[0] ?? null;
        $this->renderPage('welcome', $data, 'Tableau de bord');
    }

    public function workspace(): void
    {
        $path = (string) $this->app->request()->url;
        $screen = trim((string) parse_url($path, PHP_URL_PATH), '/');
        $parts = explode('/', $screen);
        $key = (string) end($parts);
        $labels = [
            'nouvelle' => ['Nouvelle commande', 'new-order'],
            'commandes' => ['Commandes', 'orders'],
            'historique' => ['Historique', 'history'],
            'menu' => ['Gestion du menu', 'menu'],
            'finances' => ['Finances', 'finances'],
            'comptes' => ['Comptes et rôles', 'accounts'],
            'journal' => ['Journal des activités', 'audit'],
        ];
        $definition = $labels[$key] ?? ['Espace de travail', 'dashboard'];
        $userId = $this->sessionUserId();
        $data = ['screen_title' => $definition[0], 'active_page' => $definition[1], 'screen_key' => $key];
        if ($key === 'nouvelle' || $key === 'menu') {
            $data['products'] = $this->workspace->products();
            $data['csrf_token'] = $this->csrfToken();
            if ($key === 'menu') {
                $data['categories'] = $this->workspace->categories();
            }
        } elseif ($key === 'commandes') {
            $filter = trim((string) ($this->app->request()->query->statut ?? ''));
            $data['orders'] = $this->workspace->orders($this->section() === 'employe' ? $userId : null, $filter ?: null);
            $data['status_labels'] = $this->customers->orderStatusLabels();
            $data['selected_status'] = $filter;
            $data['csrf_token'] = $this->csrfToken();
        } elseif ($key === 'historique') {
            $filter = trim((string) ($this->app->request()->query->statut ?? ''));
            $data['history'] = $this->workspace->history($this->section() === 'employe' ? $userId : null, $filter ?: null);
            $data['status_labels'] = $this->customers->orderStatusLabels();
            $data['selected_status'] = $filter;
        } elseif ($key === 'finances') {
            $finance = $this->workspace->financeSummary();
            $data = array_merge($data, $finance);
            $data['csrf_token'] = $this->csrfToken();
        }
        $this->renderPage('workspace', [
            'screen_title' => $definition[0],
            'active_page' => $definition[1],
            'screen_key' => $data['screen_key'],
            'products' => $data['products'] ?? [],
            'categories' => $data['categories'] ?? [],
            'csrf_token' => $data['csrf_token'] ?? '',
            'orders' => $data['orders'] ?? [],
            'status_labels' => $data['status_labels'] ?? [],
            'selected_status' => $data['selected_status'] ?? '',
            'history' => $data['history'] ?? [],
            'paid' => $data['paid'] ?? 0,
            'expenses_total' => $data['expenses_total'] ?? 0,
            'profit' => $data['profit'] ?? 0,
            'expenses' => $data['expenses'] ?? [],
        ], $definition[0]);
    }

    public function storeOrder(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }
        $name = trim((string) ($data->customer_name ?? ''));
        $phone = trim((string) ($data->phone ?? ''));
        $address = trim((string) ($data->address ?? ''));
        $quantities = $data->quantities ?? [];
        if ($name === '' || $phone === '' || $address === '' || !is_array($quantities)) {
            $this->setFlash('Renseignez le client, son téléphone, son adresse et les pizzas.', 'error');
            $this->app->redirect('/employe/commandes/nouvelle');
            return;
        }

        $customerId = null;
        foreach ($this->customers->all() as $customer) {
            if (preg_replace('/\\D+/', '', (string) $customer->phone) === preg_replace('/\\D+/', '', $phone)) {
                $customerId = (int) $customer->id_customer;
                break;
            }
        }
        if ($customerId === null) {
            $customer = $this->customers->create($name, $phone, $address);
            $customerId = (int) $customer->id_customer;
        }

        try {
            $orderId = $this->workspace->createOrder($this->sessionUserId(), $customerId, $quantities);
        } catch (\InvalidArgumentException $exception) {
            $this->setFlash($exception->getMessage(), 'error');
            $this->app->redirect('/employe/commandes/nouvelle');
            return;
        }
        $this->setFlash('Commande #' . $orderId . ' enregistrée.');
        $this->app->redirect('/employe/commandes');
    }

    public function advanceOrder(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->workspace->advanceOwnOrder((int) $id, $this->sessionUserId())) {
            $this->setFlash('Cette commande ne peut plus avancer.', 'error');
        } else {
            $this->setFlash('Le statut de la commande a été avancé.');
        }
        $this->app->redirect('/employe/commandes');
    }

    public function payOrder(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->workspace->markOwnOrderPaid((int) $id, $this->sessionUserId())) {
            $this->setFlash('Cette commande est déjà payée ou ne vous appartient pas.', 'error');
        } else {
            $this->setFlash('Paiement enregistré.');
        }
        $this->app->redirect('/employe/commandes');
    }

    public function createProduct(): void
    {
        $this->persistProduct(null);
    }

    public function updateProduct(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        $this->persistProduct((int) $id);
    }

    public function createExpense(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }
        $label = trim((string) ($data->label ?? ''));
        $amount = filter_var($data->amount ?? null, FILTER_VALIDATE_FLOAT);
        if ($label === '' || !is_float($amount) || $amount <= 0) {
            $this->setFlash('Saisissez un libellé et un montant valide.', 'error');
            $this->app->redirect('/gestionaire/finances');
            return;
        }
        $this->workspace->createExpense($label, $amount, $this->sessionUserId());
        $this->setFlash('Dépense enregistrée.');
        $this->app->redirect('/gestionaire/finances');
    }

    private function persistProduct(?int $productId): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }
        $name = trim((string) ($data->name ?? ''));
        $categoryId = filter_var($data->id_category ?? null, FILTER_VALIDATE_INT);
        $price = filter_var($data->price ?? null, FILTER_VALIDATE_FLOAT);
        $available = filter_var($data->is_available ?? 1, FILTER_VALIDATE_INT);
        if ($name === '' || !is_int($categoryId) || $categoryId < 1 || !is_float($price) || $price < 0 || !in_array($available, [0, 1], true)) {
            $this->setFlash('Vérifiez le nom, la catégorie et le prix du produit.', 'error');
            $this->app->redirect('/gestionaire/menu');
            return;
        }
        $this->workspace->saveProduct($name, $categoryId, $price, $available, $this->sessionUserId(), $productId);
        $this->setFlash($productId === null ? 'Pizza ajoutée au catalogue.' : 'Produit modifié.');
        $this->app->redirect('/gestionaire/menu');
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
            'active_page' => isset($data['active_page'])
                ? (string) $data['active_page']
                : ($view === 'welcome' ? 'dashboard' : 'clients'),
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

    private function sessionUserId(): int
    {
        $userId = $this->session->get('user_id');
        return is_int($userId) || (is_string($userId) && ctype_digit($userId)) ? (int) $userId : 0;
    }
}
