<?php

namespace App\Exceptions;

use RuntimeException;

/** Прохождение отклонено внутри транзакции (например, лимит исчерпан конкурентной отправкой) */
class SubmissionRejectedException extends RuntimeException
{
}
