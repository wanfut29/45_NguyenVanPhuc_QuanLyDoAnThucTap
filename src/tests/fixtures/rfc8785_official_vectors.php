<?php

declare(strict_types=1);

/**
 * Official RFC 8785 examples and Appendix B vectors.
 *
 * Source: RFC 8785 Sections 3.2.2, 3.2.3, and Appendix B.
 * https://www.rfc-editor.org/rfc/rfc8785.html
 */
return [
    'section_3_2_2' => [
        'input_json' => <<<'JSON'
{
  "numbers": [333333333.33333329, 1E30, 4.50, 2e-3, 0.000000000000000000000000001],
  "string": "\u20ac$\u000F\u000aA'\u0042\u0022\u005c\\\"\/",
  "literals": [null, true, false]
}
JSON,
        'canonical_json' => <<<'JSON'
{"literals":[null,true,false],"numbers":[333333333.3333333,1e+30,4.5,0.002,1e-27],"string":"€$\u000f\nA'B\"\\\\\"/"}
JSON,
    ],
    'section_3_2_3_sorting' => [
        'input_json' => <<<'JSON'
{
  "\u20ac": "Euro Sign",
  "\r": "Carriage Return",
  "\ufb33": "Hebrew Letter Dalet With Dagesh",
  "1": "One",
  "\ud83d\ude00": "Emoji: Grinning Face",
  "\u0080": "Control",
  "\u00f6": "Latin Small Letter O With Diaeresis"
}
JSON,
        'value_order' => [
            'Carriage Return',
            'One',
            'Control',
            'Latin Small Letter O With Diaeresis',
            'Euro Sign',
            'Emoji: Grinning Face',
            'Hebrew Letter Dalet With Dagesh',
        ],
    ],
    'appendix_b' => [
        ['0000000000000000', '0', 'Zero'],
        ['8000000000000000', '0', 'Minus zero'],
        ['0000000000000001', '5e-324', 'Minimum positive number'],
        ['8000000000000001', '-5e-324', 'Minimum negative number'],
        ['7fefffffffffffff', '1.7976931348623157e+308', 'Maximum positive number'],
        ['ffefffffffffffff', '-1.7976931348623157e+308', 'Maximum negative number'],
        ['4340000000000000', '9007199254740992', 'Maximum positive integer sample'],
        ['c340000000000000', '-9007199254740992', 'Maximum negative integer sample'],
        ['4430000000000000', '295147905179352830000', 'Approximately 2**68'],
        ['44b52d02c7e14af5', '9.999999999999997e+22', 'Exponent boundary below 1e23'],
        ['44b52d02c7e14af6', '1e+23', '1e23'],
        ['44b52d02c7e14af7', '1.0000000000000001e+23', 'Exponent boundary above 1e23'],
        ['444b1ae4d6e2ef4e', '999999999999999700000', 'Decimal threshold sample 1'],
        ['444b1ae4d6e2ef4f', '999999999999999900000', 'Decimal threshold sample 2'],
        ['444b1ae4d6e2ef50', '1e+21', '1e21 exponent threshold'],
        ['3eb0c6f7a0b5ed8c', '9.999999999999997e-7', 'Below 1e-6 threshold'],
        ['3eb0c6f7a0b5ed8d', '0.000001', '1e-6 decimal threshold'],
        ['41b3de4355555553', '333333333.3333332', 'Rounding sample 1'],
        ['41b3de4355555554', '333333333.33333325', 'Rounding sample 2'],
        ['41b3de4355555555', '333333333.3333333', 'Rounding sample 3'],
        ['41b3de4355555556', '333333333.3333334', 'Rounding sample 4'],
        ['41b3de4355555557', '333333333.33333343', 'Rounding sample 5'],
        ['becbf647612f3696', '-0.0000033333333333333333', 'Negative decimal sample'],
        ['43143ff3c1cb0959', '1424953923781206.2', 'Round to even'],
    ],
    'appendix_b_non_finite' => [
        ['7fffffffffffffff', 'NaN'],
        ['7ff0000000000000', 'Infinity'],
    ],
];
