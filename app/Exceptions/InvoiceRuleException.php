<?php

namespace App\Exceptions;

use RuntimeException;

/** Kršitev poslovnega pravila (prikaže se uporabniku kot napaka obrazca). */
class InvoiceRuleException extends RuntimeException {}
