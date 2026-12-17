<?php
namespace Plinct\Api\Application\Config;

use Plinct\Api\Application\Authentication\AuthenticationUseCase;
use Plinct\Api\Application\Support\SanitizeParams;
use Plinct\Api\Domain\Configuration\ConfigurationDomain;
use Plinct\Api\Infrastructure\Persistence\Database\DatabaseActions;
use ReflectionException;

readonly class ConfigUseCase
{
	public function __construct(
		private DatabaseActions $databaseActions,
		private AuthenticationUseCase $authenticationUseCase
	) { }

	public function config(): array
	{
		$hostname = ConfigurationDomain::getHost();
		$database = ConfigurationDomain::getDatabase();
		$tables = ConfigurationDomain::getTables();
		if(!$hostname || !$database || !$tables) {
			return ['status'=>false, 'message'=>'Configuration not found'];
		}
		return [
			'status' => true,
			'message' => 'Configuration found',
			'data' => [
				'hostname' => ConfigurationDomain::getHost(),
				'database' => ConfigurationDomain::getDatabase(),
				'tables' => ConfigurationDomain::getTables()
			]
		];
	}

	/**
	 * @throws ReflectionException
	 */
	public function installDatabase(array $parseBody): array
	{
		$name = $parseBody['name'] ?? null;
		$email = $parseBody['email'] ?? null;
		$password = $parseBody['password'] ?? null;
		$passwordConfirm = $parseBody['passwordConfirm'] ?? null;

		// VERIFICA SE SENHAS SÃO IGUAIS
		if ($password !== $passwordConfirm) {
			return ['status'=>false, 'message'=>'Passwords do not match'];
		}
		// VERIFICA SE EXISTE NOME, EMAIL E SENHA
		if (!$name || !$email || !$password) {
			return ['status'=>false, 'message'=>'Name, email and password are required'];
		}

		$nameError = SanitizeParams::validateName($name);
		if ($nameError !== true) {
			return ['status'=>false, 'message'=>$nameError];
		}

		$emailError = SanitizeParams::validateEmail($email);
		if ($emailError !== true) {
			return ['status'=>false, 'message'=>$emailError];
		}

		$passwordError = SanitizeParams::validatePassword($password);
		if ($passwordError !== true) {
			return ['status'=>false, 'message'=>$passwordError];
		}

		// INSTALAR BANCO DE DADOS
		$installed = $this->databaseActions->installDatabase();
		if (!empty($installed)) {
			return ['status'=>false, 'message'=>'Error installing database', 'data' => $installed];
		}

		// CRIAR NOVO USUÁRIO
		$createdUser = $this->authenticationUseCase->register(['name' => $name, 'email' => $email, 'password' => $password, 'passwordConfirm' => $passwordConfirm]);
		if ($createdUser['status'] === false) {
			return $createdUser;
		}
		$iduser = $createdUser['data']['iduser'];

		// DA PRIVILÉGIOS DE ADMINISTRADOR
		$privileges = $this->databaseActions->create('user_privileges', ['iduser' => $iduser, 'function' => 5, 'action' => 'crud', 'namespace' => 'all', 'userCreator' => $iduser]);
		if ($privileges['status'] === false) {
			return $privileges;
		}

		return ['status' => true, 'message' => 'Basic database installed'];
	}
}
