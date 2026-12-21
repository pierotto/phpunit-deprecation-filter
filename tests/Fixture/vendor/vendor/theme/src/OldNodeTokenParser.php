<?php

declare(strict_types=1);

namespace Vendor\Theme;

use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

final class OldNodeTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);

        return new OldNode([], [], $token->getLine());
    }

    public function getTag(): string
    {
        return 'old_node';
    }
}
