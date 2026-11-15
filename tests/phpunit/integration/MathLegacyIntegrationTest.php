<?php
namespace MediaWiki\Extension\Math\Tests\ParsoidHandlers;

use MediaWiki\Extension\Math\Hooks\MathFormulaPostRenderRevisionHook;
use MediaWiki\Extension\Math\MathConfig;
use MediaWiki\Extension\Math\Tests\HookIntegrationSetupTrait;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Title\Title;
use MediaWikiIntegrationTestCase;

/**
 * @group Database
 * @covers \MediaWiki\Extension\Math\HookHandlers\ParserHooksHandler
 * @coversDefaultClass \MediaWiki\Extension\Math\HookHandlers\ParserHooksHandler
 */
class MathLegacyIntegrationTest
	extends MediaWikiIntegrationTestCase
	implements MathFormulaPostRenderRevisionHook
{

	use HookIntegrationSetupTrait;

	public function testParsoidRendering() {
		$this->setupTestEnviroment();

		$wt = '<math>TEST_FORMULA_1</math> <math>TEST_FORMULA_2</math>';

		$title = Title::makeTitle( NS_MAIN, 'TestPage' );
		$parserOptions = ParserOptions::newCanonical( 'canonical' );
		$parserOptions->setOption( 'math', MathConfig::MODE_SOURCE );

		$parser = $this->getServiceContainer()->getParserFactory()->getInstance();
		$output = $parser->parse( $wt, $title, $parserOptions );
		$html = $output->getContentHolderText();
		$this->assertStringContainsString( 'source:TEST_FORMULA_1:modified', $html );
		$this->assertStringContainsString( 'source:TEST_FORMULA_2:modified', $html );
		$this->assertMathHookFiredAll( [
			'<render>source:TEST_FORMULA_1</render>',
			'<render>source:TEST_FORMULA_2</render>'
		] );
	}

	public static function provideTags() {
		return [
			'math' => [ '<math>a^2</math>' ],
			'chem' => [ '<chem>H2O</chem>' ],
			'ce' => [ '<ce>H2O</ce>' ],
		];
	}

	/**
	 * @dataProvider provideTags
	 */
	public function testOutputIsNoNowikiMarker( string $wt ) {
		$this->setupTestEnviroment();
		$parserOptions = ParserOptions::newCanonical( 'canonical' );
		$parserOptions->setOption( 'math', MathConfig::MODE_SOURCE );
		$parser = $this->getServiceContainer()->getParserFactory()->getInstance();
		$parser->startExternalParse( Title::makeTitle( NS_MAIN, 'TestPage' ), $parserOptions, Parser::OT_HTML );

		$text = $parser->replaceVariables( $wt );
		$this->assertSame( $text, $parser->getStripState()->replaceNoWikis( $text, static fn () => 'nowiki' ) );
		$this->assertStringContainsString( 'source:', $parser->getStripState()->unstripBoth( $text ) );
	}
}
