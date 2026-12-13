<?php
declare(strict_types=1);

namespace Marketplace\InterfaceAdapters\Http;

use InvalidArgumentException;
use JsonException;
use Marketplace\Application\Catalog\Catalog;
use Marketplace\Application\Catalog\CatalogConflict;
use Marketplace\Domain\Catalog\EntryData;
use Marketplace\Domain\Catalog\Resource;
use mysqli_sql_exception;
use OutOfBoundsException;
use stdClass;
use Throwable;

final readonly class CatalogController
{
    public function __construct(private Catalog $catalog, private JsonView $view)
    {
    }

    public function handle(?Resource $resource, array $server, array $query): never
    {
        if ($resource === null) {
            $this->view->send(404, ['error' => 'Ресурс не найден']);
        }
        $method = $server['REQUEST_METHOD'];
        if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
            header('Allow: GET, POST, PUT, DELETE');
            $this->view->send(405, ['error' => 'Метод не поддерживается']);
        }

        try {
            $id = isset($query['id']) ? EntryData::positiveId($query['id']) : null;
            if ($id === null && in_array($method, ['PUT', 'DELETE'], true)) {
                throw new InvalidArgumentException('Укажите id в URL');
            }
            if ($method === 'GET') {
                $this->view->send(200, ['data' => $this->catalog->get($resource, $id)]);
            }
            if ($method === 'DELETE') {
                $this->catalog->delete($resource, $id);
                $this->view->send(200, ['message' => 'Запись удалена', 'id' => $id]);
            }

            $data = EntryData::from($resource, $this->jsonFields($server['CONTENT_TYPE'] ?? ''));
            $row = $this->catalog->save($resource, $data, $method === 'POST' ? null : $id);
            if ($method === 'POST') {
                header('Location: /api/' . $resource->value . '.php?id=' . $row['id']);
            }
            $this->view->send($method === 'POST' ? 201 : 200, ['data' => $row]);
        } catch (InvalidArgumentException $error) {
            $this->view->send(400, ['error' => $error->getMessage()]);
        } catch (OutOfBoundsException $error) {
            $this->view->send(404, ['error' => $error->getMessage()]);
        } catch (CatalogConflict $error) {
            $this->view->send(409, ['error' => $error->getMessage()]);
        } catch (mysqli_sql_exception $error) {
            error_log($error->getMessage());
            $this->view->send(500, ['error' => 'Ошибка базы данных. Проверьте настройки и SQL инициализацию']);
        } catch (Throwable $error) {
            error_log($error->getMessage());
            $this->view->send(500, ['error' => 'Внутренняя ошибка сервера']);
        }
    }

    private function jsonFields(string $contentType): array
    {
        if (strtolower(trim(explode(';', $contentType, 2)[0])) !== 'application/json') {
            $this->view->send(415, ['error' => 'Нужен Content-Type application/json']);
        }
        try {
            $decoded = json_decode(file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Некорректный JSON');
        }
        if (!$decoded instanceof stdClass) {
            throw new InvalidArgumentException('Тело запроса должно быть JSON объектом');
        }
        return (array)$decoded;
    }
}
