<?php

declare(strict_types=1);

namespace Amocrm;

class Client
{
	private string $domain;
	private string $token;

	/**
	 * Принимает домен аккаунта и долгосрочный токен. Создаёт клиент amoCRM.
	 *
	 * Пример создания клиента для прямых запросов к API
	 *
	 *     $client = new \Amocrm\Client('mycompany.amocrm.ru', $longLivedToken);
	 *
	 * @param string $domain Домен аккаунта без схемы и слеша, например 'mycompany.amocrm.ru'.
	 * @param string $longLivedToken Токен со вкладки «Ключи» интеграции. Передаётся без префикса Bearer и пробелов по краям.
	 * @throws AmocrmException Если домен некорректен или токен пустой.
	 * @see https://www.amocrm.ru/developers/content/oauth/step-by-step
	 */
	public function __construct(string $domain, string $longLivedToken)
	{
		// Проверяем домен аккаунта и наличие токена.
		if (filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
			throw new AmocrmException('Укажите корректный домен аккаунта amoCRM.');
		}

		if (trim($longLivedToken) === '') {
			throw new AmocrmException('Укажите долгосрочный токен amoCRM.');
		}

		// Сохраняем домен и токен в том виде, в котором их передал вызывающий код.
		$this->domain = $domain;
		$this->token = $longLivedToken;
	}

	/**
	 * Выполняет запрос к amoCRM.
	 *
	 * Пример получения сделки и обновления её бюджета
	 *
	 * 	$lead = $client->request('GET', '/api/v4/leads/10');
	 * 	$updated = $client->request('PATCH', '/api/v4/leads/10', [
	 * 		'price' => 1500,
	 * 	]);
	 *
	 * Для GET укажите строку запроса прямо в $path, например '/api/v4/leads?page=1&limit=25'. Одиночный PATCH
	 * принимает ассоциативный массив, пакетный — список массивов. Метод возвращает весь ответ, в том числе
	 * _embedded и ссылки на страницы, если они есть. Лимиты amoCRM — до 7 запросов в секунду на интеграцию и
	 * до 50 на аккаунт. HTTP 429 передаётся как AmocrmException, повтор запроса остаётся за вызывающим кодом.
	 *
	 * Примеры результата в PHP. Показаны основные поля.
	 *
	 * 	$lead = [
	 * 		'id' => 10,
	 * 		'name' => 'Заявка',
	 * 		'price' => 1000,
	 * 	];
	 * 	$updated = [
	 * 		'id' => 10,
	 * 		'updated_at' => 1796803200,
	 * 	];
	 *
	 * @param string $method HTTP-метод, например GET, POST или PATCH.
	 * @param string $path Путь API с начальным слешем и необязательной строкой запроса.
	 * @param array|null $data Тело запроса для отправки в JSON или null для запроса без тела.
	 * @return array Данные JSON-ответа. При HTTP 204 или HTTP 202 без тела возвращается [].
	 * @throws AmocrmException При ошибке запроса, кодирования тела или разбора ответа.
	 * @see https://www.amocrm.ru/developers/content/api/recommendations
	 */
	public function request(string $method, string $path, ?array $data = null): array
	{
		// Для ошибок сохраняем метод и путь API без параметров запроса.
		$operation = $method . ' ' . explode('?', $path, 2)[0];

		// Готовим запрос с токеном и ограничиваем время ожидания ответа.
		$options = [
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTPHEADER => [
				'Authorization: Bearer ' . $this->token,
				'Content-Type: application/json',
				'Accept: application/json',
			],
		];

		// Кодируем тело, если оно передано.
		if ($data !== null) {
			$body = json_encode($data);

			if ($body === false) {
				throw new AmocrmException($operation . ': не удалось преобразовать данные запроса amoCRM в JSON.');
			}

			$options[CURLOPT_POSTFIELDS] = $body;
		}

		// Отправляем запрос и сохраняем результат до закрытия соединения.
		$curl = curl_init('https://' . $this->domain . '/' . ltrim($path, '/'));

		if ($curl === false) {
			throw new AmocrmException($operation . ': не удалось инициализировать запрос к amoCRM.');
		}

		curl_setopt_array($curl, $options);
		$response = curl_exec($curl);
		$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
		$errorCode = curl_errno($curl);
		curl_close($curl);

		// Сообщаем о сбое соединения или об ошибке API с телом ответа.
		if ($response === false) {
			throw new AmocrmException(
				$operation . ': не удалось выполнить запрос к amoCRM. Код cURL: ' . $errorCode . '.'
			);
		}

		if ($status < 200 || $status >= 300) {
			throw new AmocrmException(
				$operation . ': ошибка запроса к amoCRM. HTTP ' . $status . '. Ответ: ' . $response,
				$status
			);
		}

		// Возвращаем пустой массив при ответе без тела и разбираем JSON при наличии данных.
		if ($status === 204 || ($status === 202 && $response === '')) {
			return [];
		}

		$result = json_decode($response, true);

		if (!is_array($result)) {
			throw new AmocrmException(
				$operation . ': amoCRM вернула ответ, который не удалось прочитать как массив JSON.',
				$status
			);
		}

		return $result;
	}
}
