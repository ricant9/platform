<?php
// src/Doctrine/JsonContainsFunction.php

namespace App\Doctrine;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

class JsonContainsFunction extends FunctionNode
{
    private $jsonDoc;
    private $jsonVal;
    private $path;

    public function getSql(SqlWalker $sqlWalker): string
    {
        $jsonDoc = $sqlWalker->walkStringPrimary($this->jsonDoc);
        $jsonVal = $sqlWalker->walkStringPrimary($this->jsonVal);
        
        if ($this->path !== null) {
            $path = $sqlWalker->walkStringPrimary($this->path);
            return "JSON_CONTAINS($jsonDoc, $jsonVal, $path)";
        }
        
        return "JSON_CONTAINS($jsonDoc, $jsonVal)";
    }

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        
        $this->jsonDoc = $parser->StringPrimary();
        $parser->match(TokenType::T_COMMA);
        $this->jsonVal = $parser->StringPrimary();
        
        $lexer = $parser->getLexer();
        if ($lexer->isNextToken(TokenType::T_COMMA)) {
            $parser->match(TokenType::T_COMMA);
            $this->path = $parser->StringPrimary();
        }
        
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }
}