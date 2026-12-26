<?php

declare(strict_types=1);

namespace Pierotto\DevStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\FunctionLike;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks an array literal with the method call it is an argument of. The call stack of the scope
 * cannot tell: it leaves out a call PHPStan does not resolve, and a closure inherits it.
 */
final class ArrayReceiverVisitor extends NodeVisitorAbstract
{
    public const string RECEIVER = 'devStandards.arrayReceiver';

    private const string ARGUMENT_OF = 'devStandards.argumentOf';

    /** @var list<MethodCall|null> */
    private array $receivers = [];

    public function beforeTraverse(array $nodes): ?array
    {
        $this->receivers = [];

        return null;
    }

    public function enterNode(Node $node): null
    {
        if ($node instanceof CallLike) {
            // A copy without the arguments, so that the array does not refer back to its own parent.
            $receiver = $node instanceof MethodCall || $node instanceof NullsafeMethodCall
                ? new MethodCall($node->var, $node->name)
                : null;
            foreach ($node->getRawArgs() as $argument) {
                $argument->setAttribute(self::ARGUMENT_OF, $receiver);
            }
        }

        if ($node instanceof Arg) {
            $receiver = $node->getAttribute(self::ARGUMENT_OF);
            $this->receivers[] = $receiver instanceof MethodCall ? $receiver : null;
        } elseif ($node instanceof FunctionLike) {
            $this->receivers[] = null;
        } elseif ($node instanceof Array_) {
            $node->setAttribute(self::RECEIVER, \array_last($this->receivers));
        }

        return null;
    }

    public function leaveNode(Node $node): null
    {
        if ($node instanceof Arg || $node instanceof FunctionLike) {
            \array_pop($this->receivers);
        }

        return null;
    }
}
