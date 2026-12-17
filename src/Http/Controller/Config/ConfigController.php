<?php
namespace Plinct\Api\Http\Controller\Config;

use Exception;
use Plinct\Api\Application\Config\ConfigUseCase;
use Plinct\Api\Application\Config\InstallModuleUseCase;
use Plinct\Api\Application\Config\UpdateVersionUseCase;
use Plinct\Api\Support\SupportController;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;

readonly class ConfigController
{
	public function __construct(
		private InstallModuleUseCase $installModuleUseCase,
		private UpdateVersionUseCase $updateVersionUseCase,
		private ConfigUseCase $configUseCase
	) { }

	public function config(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
	{
		$returnData = $this->configUseCase->config();
		$response->getBody()->write(json_encode($returnData, JSON_UNESCAPED_SLASHES));
		return $response;
	}

	/**
	 * @param ServerRequestInterface $request
	 * @param ResponseInterface $response
	 * @return ResponseInterface
	 */
	public function installModule(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
	{
		$moduleName = $request->getParsedBody()['moduleName'] ?? null;
		if ($moduleName) {
			$returnData = $this->installModuleUseCase->installModule($moduleName);
		} else {
			$returnData = ['status'=>false, 'message' => 'No module name provided', 'data' =>[]];
		}
		$response->getBody()->write(json_encode($returnData));
		return $response;
	}

	/**
	 * @throws Exception
	 */
	public function update(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
	{
		$queryParams = $request->getQueryParams();
		if ($queryParams['update'] === 'v2tov3') {
			$returnData = $this->updateVersionUseCase->v2topv3();
		} else {
			$returnData = ['status'=>false, 'message' => 'No module name provided', 'data' =>[]];
		}
		$response->getBody()->write(json_encode($returnData));
		return $response;
	}

	/**
	 * @throws ReflectionException
	 */
	public function installDatabase(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
	{
		$parseBody = $request->getParsedBody();
		$useCaseData = $this->configUseCase->installDatabase(SupportController::sanitizeParams('config',$parseBody));
		$response->getBody()->write(json_encode($useCaseData));
		return $response;
	}
}
