<?php
/**
 * Standalone tests for what the release workflow publishes.
 *
 * @package ImageCDN
 */

/**
 * The workflow (.github/workflows/main.yml) turns the vendored APIData.sample.php into the
 * released config/APIData.php. The SDK's own copy points at staging, so updating the SDK with
 * Composer overwrites the production addresses kept here.
 */
class ReleaseConfigTest extends \PHPUnit\Framework\TestCase {

	public function testTheReleasedConfigPointsAtProduction() {
		$sample = file_get_contents( __DIR__ . '/../../vendor/imageengine/php-sdk/config/APIData.sample.php' );

		$this->assertStringContainsString( "IE_MICROSERVICE_URI = 'https://control-api.imageengine.io'", $sample );
		$this->assertStringContainsString( "SM_AUTH_SERVICE_URI = 'https://auth.imageengine.io'", $sample );
		$this->assertStringContainsString( "CO2_URI = 'https://co2.imageengine.io'", $sample );
		$this->assertStringContainsString( "TOKEN = '***'", $sample, 'the workflow replaces *** with the token' );
	}
}
