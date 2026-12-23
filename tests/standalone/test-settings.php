<?php
/**
 * Standalone tests for the admin settings handlers.
 *
 * @package ImageCDN
 */

use ImageEngine\ImageCDN;
use ImageEngine\Settings;

/**
 * Tests permission checks and outbound requests in ImageEngine\Settings.
 */
class SettingsTest extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		image_cdn_test_reset();
		ImageCDN::$tests_running = true;
		ImageCDN::$test_options  = array( 'url' => 'https://images.example' );
		$_POST                   = array();
	}

	/**
	 * Calls a handler that ends by sending JSON and returns the captured response.
	 */
	private function capture_json( callable $handler ) {
		try {
			$handler();
		} catch ( Image_CDN_Test_JSON_Response $response ) {
			return $response;
		}
		$this->fail( 'Handler did not send a JSON response' );
	}

	public function testTestConfigRejectsUserWithoutManageOptions() {
		$_POST['cdn_url'] = 'https://images.example';

		$response = $this->capture_json( array( Settings::class, 'test_config' ) );

		$this->assertFalse( $response->success );
		$this->assertSame( 403, $response->status );
		$this->assertSame( array(), $GLOBALS['image_cdn_test']['remote_calls'], 'No outbound request may be made' );
	}

	public function testAnalyticsRejectsUserWithoutManageOptions() {
		$_POST['cdn_url'] = 'https://images.example';

		$response = $this->capture_json( array( Settings::class, 'analytics' ) );

		$this->assertFalse( $response->success );
		$this->assertSame( 403, $response->status );
	}

	public function deliveryAddresses() {
		return array(
			'site with HTTPS'    => array( 'https://abc123.dev.cdn.imgeng.in' ),
			'site without HTTPS' => array( 'http://abc123.dev.cdn.imgeng.in' ),
		);
	}

	/**
	 * @dataProvider deliveryAddresses
	 */
	public function testAnalyticsAsksForTheDeliveryAddressWithoutItsScheme( $url ) {
		$client = new class() {
			public $cnames = array();

			public function statistics( $cname ) {
				$this->cnames[] = $cname;
				return array(
					'metadata'               => array(
						'period' => array(
							'start' => '2026-12-01T00:00:00Z',
							'end'   => '2026-12-23T00:00:00Z',
						),
					),
					'carbon_emissions_saved' => array(
						'original' => array( 'nice' => '3 grams' ),
						'saved'    => array( 'nice' => '2 grams' ),
						'final'    => array( 'nice' => '1 gram' ),
					),
					'payload_reduction'      => array(
						'percent'   => 50,
						'original'  => '2 MB',
						'optimized' => '1 MB',
						'saved'     => '1 MB',
					),
					'smart_bytes'            => '1 MB',
					'cache_hit_ratio_nice'   => array(
						'hits'            => '9.0',
						'misses'          => '1.0',
						'hit_percentage'  => 90,
						'miss_percentage' => 10,
					),
				);
			}
		};

		ImageCDN::$test_options            = array( 'url' => $url );
		$GLOBALS['image_cdn_test']['caps'] = array( 'manage_options' );
		$_POST['cdn_url']                  = $url;
		Settings::$_client                 = $client;
		try {
			$response = $this->capture_json( array( Settings::class, 'analytics' ) );
		} finally {
			Settings::$_client = null;
		}

		$this->assertSame( array( 'abc123.dev.cdn' ), $client->cnames );
		$this->assertTrue( $response->success );
		$this->assertStringContainsString( '2 grams saved', $response->data['message'] );
	}

	public function testTestConfigUsesSafeRequestForDeliveryAddress() {
		$GLOBALS['image_cdn_test']['caps'] = array( 'manage_options' );
		$_POST['cdn_url']                  = 'https://images.example';

		$response = $this->capture_json( array( Settings::class, 'test_config' ) );

		$calls = $GLOBALS['image_cdn_test']['remote_calls'];
		$this->assertSame( 'wp_safe_remote_get', end( $calls )[0] );
		$this->assertStringStartsWith( 'https://images.example/', end( $calls )[1] );
		$this->assertFalse( $response->success, 'Stubbed safe request fails, so the test reports an error' );
	}

	public function testTestConfigScriptOnlyOnSettingsScreen() {
		$GLOBALS['image_cdn_test']['caps'] = array( 'manage_options' );

		$GLOBALS['image_cdn_test']['screen'] = 'profile';
		$this->assertSame( '', $this->render( array( Settings::class, 'register_test_config' ) ) );

		$GLOBALS['image_cdn_test']['screen'] = Settings::SETTINGS_SCREEN_ID;
		$this->assertStringContainsString( 'nonce-image-cdn-test-config', $this->render( array( Settings::class, 'register_test_config' ) ) );
	}

	public function testTestConfigResultsAreShownAsText() {
		$GLOBALS['image_cdn_test']['caps']   = array( 'manage_options' );
		$GLOBALS['image_cdn_test']['screen'] = Settings::SETTINGS_SCREEN_ID;

		$script = $this->render( array( Settings::class, 'register_test_config' ) );

		$this->assertStringNotContainsString( 'innerHTML', $script );
		$this->assertStringContainsString( "querySelector('.image-cdn-result').textContent = res.message", $script );
	}

	public function testTestConfigScriptNotPrintedForUserWithoutManageOptions() {
		$GLOBALS['image_cdn_test']['screen'] = Settings::SETTINGS_SCREEN_ID;

		$this->assertSame( '', $this->render( array( Settings::class, 'register_test_config' ) ) );
	}

	public function testAnalyticsScriptNotPrintedOffSettingsScreen() {
		$GLOBALS['image_cdn_test']['caps']   = array( 'manage_options' );
		$GLOBALS['image_cdn_test']['screen'] = 'dashboard';

		$this->assertSame( '', $this->render( array( Settings::class, 'register_analytics' ) ) );
	}

	public function testAdminNoticesAreEscaped() {
		$GLOBALS['image_cdn_test']['options']['image_cdn_notices'] = array(
			array(
				'type'    => 'error',
				'message' => 'Check <script>alert(1)</script>',
				'tab'     => null,
			),
		);

		Settings::admin_notices();

		$this->assertSame(
			array( '<b>Check &lt;script&gt;alert(1)&lt;/script&gt;</b>' ),
			$GLOBALS['image_cdn_test']['admin_notices']
		);
	}

	private function render( callable $callback ) {
		ob_start();
		$callback();
		return ob_get_clean();
	}
}
