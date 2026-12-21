<?php

declare(strict_types=1);

namespace Vendor\Theme;

use Twig\Node\Node;
use Twig\Node\TextNode;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * Uses a deprecated feature of Twig on its own.
 */
final class OldTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        new Token(Token::ARROW_TYPE, null, $token->getLine());
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);

        return new TextNode('', $token->getLine());
    }

    public function getTag(): string
    {
        return 'old_tag';
    }
}
