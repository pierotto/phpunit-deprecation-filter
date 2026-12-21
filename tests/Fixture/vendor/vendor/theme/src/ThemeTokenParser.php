<?php

declare(strict_types=1);

namespace Vendor\Theme;

use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

final class ThemeTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);
        $body = $this->parser->subparse(static fn (Token $token): bool => $token->test('endtheme'), true);
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);

        return $body;
    }

    public function getTag(): string
    {
        return 'theme';
    }
}
