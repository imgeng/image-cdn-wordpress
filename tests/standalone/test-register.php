<?php
/**
 * Standalone tests for the sign-up and login handlers, Settings::register() and login().
 *
 * @package ImageCDN
 */

use ImageEngine\ImageCDN;
use ImageEngine\PhpSdk\Exception\ApiException;
use ImageEngine\Settings;

/**
 * Stands in for IEClient: records register() and login() calls and returns or throws what the test set.
 */
class Image_CDN_Test_Client {
	public $calls = array();
	public $result = 'abc123';
	public $exception;

	public function register( $username, $password, $plan = 'trial' ) {
		$this->calls[] = array( $username, $plan );
		if ( $this->exception ) {
			throw $this->exception;
		}
		return $this->result;
	}

	public function login( $username, $password, $plan = 'trial' ) {
		return $this->register( $username, $password, $plan );
	}
}

/**
 * Tests the admin notices that Settings::register() and login() leave for each outcome.
 */
class RegisterTest extends \PHPUnit\Framework\TestCase {

	private $client;

	protected function setUp(): void {
		image_cdn_test_reset();
		ImageCDN::$tests_running           = true;
		ImageCDN::$test_options            = array( 'url' => '' );
		Settings::$_notices                = array();
		$this->client                      = new Image_CDN_Test_Client();
		Settings::$_client                 = $this->client;
		$GLOBALS['image_cdn_test']['caps'] = array( 'administrator' );
		$_POST                             = array(
			'_wpnonce_register' => 'nonce-image_cdn_register_nonce',
			'register_username' => 'admin@blog.example',
			'register_password' => 'secret',
			'_wpnonce_login'    => 'nonce-image_cdn_login_nonce',
			'login_username'    => 'admin@blog.example',
			'login_password'    => 'secret',
		);
	}

	protected function tearDown(): void {
		Settings::$_client = null;
		$_POST             = array();
	}

	/**
	 * Runs Settings::register(), or login(), up to its redirect and returns the notices it stored.
	 */
	private function register( $handler = 'register' ) {
		try {
			Settings::$handler();
		} catch ( Image_CDN_Test_Redirect $redirect ) {
			$this->assertStringStartsWith( 'https://blog.example/wp-admin/admin.php?page=image_cdn', $redirect->location );
			return $GLOBALS['image_cdn_test']['options']['image_cdn_notices'] ?? array();
		}
		$this->fail( $handler . '() did not redirect' );
	}

	public function testRegisterSignsUpOnTheFreePlanAndSavesTheDeliveryAddress() {
		$notices = $this->register();

		$this->assertSame( array( array( 'admin@blog.example', 'free' ) ), $this->client->calls );
		$this->assertSame(
			array( array( 'type' => 'success', 'message' => 'Delivery address saved!', 'tab' => null ) ),
			$notices
		);
		$this->assertSame( 'https://abc123.imgeng.in', $GLOBALS['image_cdn_test']['options']['image_cdn']['url'] );
	}

	public function refusedSignUps() {
		return array(
			'invalid email (400)' => array( 400, 'invalid email domain' ),
			'rate limited (429)'  => array( 429, 'Too many sign-up attempts. Please wait a few minutes and try again.' ),
			'service down (503)'  => array( 503, 'ImageEngine sign-up is unavailable right now. Please try again later.' ),
		);
	}

	/**
	 * @dataProvider refusedSignUps
	 */
	public function testRegisterShowsWhyTheSignUpWasRefused( $status, $message ) {
		if ( ! class_exists( ApiException::class ) ) {
			$this->markTestSkipped( 'The vendored SDK predates ApiException; this runs once DU-524 updates it.' );
		}
		$this->client->exception = new ApiException( $message, $status );

		$notices = $this->register();

		$this->assertSame( array( array( 'type' => 'error', 'message' => $message, 'tab' => 'register' ) ), $notices );
	}

	public function testRegisterOfAnExistingUnverifiedAccountAsksToVerifyIt() {
		$this->client->exception = new Exception( 'User email address needs verification!' );

		$notices = $this->register();

		$this->assertCount( 1, $notices );
		$this->assertSame( 'error', $notices[0]['type'] );
		$this->assertSame( 'login', $notices[0]['tab'] );
		$this->assertStringContainsString( 'already has an ImageEngine account that has not been verified', $notices[0]['message'] );
		$this->assertStringContainsString( 'admin@blog.example', $notices[0]['message'] );
	}

	public function testRegisterHidesTheDetailsOfOtherFailures() {
		$this->client->exception = new Exception( 'cURL error 28: Operation timed out after 3001 milliseconds' );

		$notices = $this->register();

		$this->assertSame(
			array( array( 'type' => 'error', 'message' => 'An error occurred!', 'tab' => 'register' ) ),
			$notices
		);
	}

	public function testLoginSaysWhenTheEmailOrPasswordIsWrong() {
		if ( ! class_exists( ApiException::class ) ) {
			$this->markTestSkipped( 'The vendored SDK predates ApiException; this runs once DU-524 updates it.' );
		}
		$this->client->exception = new ApiException( 'Failed login', 400 );

		$notices = $this->register( 'login' );

		$this->assertSame(
			array( array( 'type' => 'error', 'message' => 'The email or password is not correct. Please try again.', 'tab' => 'login' ) ),
			$notices
		);
	}

	public function testLoginHidesTheDetailsOfOtherFailures() {
		$this->client->exception = new Exception( 'Failed to get delivery address' );

		$notices = $this->register( 'login' );

		$this->assertSame(
			array( array( 'type' => 'error', 'message' => 'An error occurred!', 'tab' => 'login' ) ),
			$notices
		);
	}

	public function testRegisterRefusesAUserWhoIsNotAnAdministrator() {
		$GLOBALS['image_cdn_test']['caps'] = array();

		$notices = $this->register();

		$this->assertSame( array(), $this->client->calls );
		$this->assertSame( 'Unauthorized', $notices[0]['message'] );
	}
}
