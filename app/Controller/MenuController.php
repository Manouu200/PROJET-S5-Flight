<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\MenuService;
use flight\Engine;
use flight\net\Request;
use flight\net\UploadedFile;
use flight\Session;

class MenuController
{
    /** @var Engine */
    private $app;

    /** @var MenuService */
    private $menu;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, MenuService $menu, Session $session)
    {
        $this->app = $app;
        $this->menu = $menu;
        $this->session = $session;
    }

    public function index(): void
    {
        $message = $this->session->get('menu_message');
        $messageType = $this->session->get('menu_message_type');
        $this->session->set('menu_message', null);
        $this->session->set('menu_message_type', null);
        $this->renderPage([
            'categories' => $this->menu->categories(),
            'products' => $this->menu->products(),
            'csrf_token' => $this->csrfToken(),
            'errors' => [],
            'values' => [],
            'message' => is_string($message) ? $message : '',
            'message_type' => $messageType === 'error' ? 'error' : 'success',
        ]);
    }

    public function detail(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $product = $this->menu->product((int) $id);
        if ($product === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->renderPage([
            'product' => $product,
        ], 'Détail du produit', 'product-detail');
    }

    public function storeProduct(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        $values = [
            'name' => trim((string) ($data->name ?? '')),
            'description' => trim((string) ($data->description ?? '')),
            'price' => trim((string) ($data->price ?? '')),
            'id_category' => trim((string) ($data->id_category ?? '')),
        ];
        $errors = [];
        $price = filter_var($values['price'], FILTER_VALIDATE_FLOAT);
        $categoryId = filter_var($values['id_category'], FILTER_VALIDATE_INT);
        $uploadedFiles = $this->app->request()->getUploadedFiles();
        $image = $uploadedFiles['image'] ?? null;

        if ($values['name'] === '') {
            $errors[] = 'Le nom de la pizza est obligatoire.';
        }
        if (!is_float($price) || $price < 0) {
            $errors[] = 'Saisissez un prix valide.';
        }
        if (!is_int($categoryId) || !$this->menu->categoryExists($categoryId)) {
            $errors[] = 'Choisissez une catégorie valide.';
        }
        if (!$image instanceof UploadedFile) {
            $errors[] = 'Choisissez une image pour la pizza.';
        } else {
            $imageError = $this->validateImage($image);
            if ($imageError !== null) {
                $errors[] = $imageError;
            }
        }

        if ($errors !== []) {
            $this->renderPage([
                'categories' => $this->menu->categories(),
                'products' => $this->menu->products(),
                'csrf_token' => $this->csrfToken(),
                'errors' => $errors,
                'values' => $values,
                'message' => '',
            'message_type' => 'success',
            ]);
            return;
        }

        if (!$image instanceof UploadedFile) {
            $this->app->halt(400, 'Image manquante.');
            return;
        }
        $imagePath = $this->storeImage($image);
        if ($imagePath === null) {
            $this->flash('Impossible d’enregistrer l’image. Vérifiez le format et réessayez.', 'error');
            $this->app->redirect('/gestionaire/menu');
            return;
        }

        try {
            $this->menu->createProduct(
                $values['name'],
                $values['description'],
                (float) $price,
                $imagePath,
                (int) $categoryId
            );
        } catch (\Throwable $exception) {
            $absoluteImagePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public'
                . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
            if (is_file($absoluteImagePath)) {
                unlink($absoluteImagePath);
            }
            $this->flash('La pizza n’a pas pu être enregistrée.', 'error');
            $this->app->redirect('/gestionaire/menu');
            return;
        }
        $this->flash('Pizza ajoutée au catalogue.');
        $this->app->redirect('/gestionaire/menu');
    }

    public function updateProduct(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        $price = filter_var($data->price ?? null, FILTER_VALIDATE_FLOAT);
        $categoryId = filter_var($data->id_category ?? null, FILTER_VALIDATE_INT);
        if (!is_float($price) || $price < 0 || !is_int($categoryId) || !$this->menu->categoryExists($categoryId)) {
            $this->flash('Saisissez un prix et une catégorie valides.', 'error');
            $this->app->redirect('/gestionaire/menu');
            return;
        }

        if (!$this->menu->updateProduct((int) $id, $price, $categoryId)) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->flash('Produit mis à jour.');
        $this->app->redirect('/gestionaire/menu');
    }

    public function deleteProduct(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        $result = $this->menu->deleteProduct((int) $id);
        if ($result === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }
        if ($result === false) {
            $this->flash('Cette pizza est liée à une commande et ne peut pas être supprimée.', 'error');
            $this->app->redirect('/gestionaire/menu');
            return;
        }

        $this->flash('Pizza supprimée du catalogue.');
        $this->app->redirect('/gestionaire/menu');
    }

    /** @param array<string, mixed> $data */
    private function renderPage(array $data, string $title = 'Gestion du menu', string $view = 'menu'): void
    {
        $userName = $this->session->get('user_name');
        $roleName = is_string($userName) && $userName !== '' ? $userName : 'Gestionnaire';
        $baseUrl = (string) ($this->app->get('flight.base_url') ?? '/');
        $data['base_url'] = $baseUrl;
        ob_start();
        $this->app->render('gestionaire/page/' . $view, $data);
        $content = (string) ob_get_clean();
        if (Request::getHeader('X-Requested-With') === 'XMLHttpRequest') {
            $this->app->halt(200, $content);
            return;
        }

        $this->app->render('gestionaire/layout', [
            'base_url' => $baseUrl,
            'section' => 'gestionaire',
            'role_label' => 'Gestionnaire',
            'user_name' => $roleName,
            'csp_nonce' => (string) ($this->app->get('csp_nonce') ?? ''),
            'content' => $content,
            'title' => $title,
            'active_page' => 'menu',
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('menu_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('menu_csrf_token', $token);
        }
        return $token;
    }

    private function isValidCsrfToken(string $submittedToken): bool
    {
        $expectedToken = $this->session->get('menu_csrf_token');
        return is_string($expectedToken)
            && $expectedToken !== ''
            && hash_equals($expectedToken, $submittedToken);
    }

    private function flash(string $message, string $type = 'success'): void
    {
        $this->session->set('menu_message', $message);
        $this->session->set('menu_message_type', $type);
    }

    private function validateImage(UploadedFile $image): ?string
    {
        if ($image->getError() !== UPLOAD_ERR_OK) {
            return 'Le téléversement de l’image a échoué.';
        }

        if ($image->getSize() < 1 || $image->getSize() > 5 * 1024 * 1024) {
            return 'L’image doit peser moins de 5 Mo.';
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($image->getTempName());
        if (!is_string($mimeType) || !in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 'Formats acceptés : JPEG, PNG ou WebP.';
        }

        return null;
    }

    private function storeImage(UploadedFile $image): ?string
    {
        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($image->getTempName());
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
            return null;
        }

        $filename = 'pizza-' . bin2hex(random_bytes(12)) . '.' . $extensions[$mimeType];
        $imageDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'img';
        $temporaryPath = $image->getTempName();
        $targetPath = $imageDirectory . DIRECTORY_SEPARATOR . $filename;
        if (
            !is_dir($imageDirectory)
            || !is_writable($imageDirectory)
            || !is_uploaded_file($temporaryPath)
            || file_exists($targetPath)
            || !move_uploaded_file($temporaryPath, $targetPath)
        ) {
            return null;
        }

        return 'img/' . $filename;
    }
}
