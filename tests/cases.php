<?php
/* The tags to try and what each must give. "was" is what the last published version gave, where that differed. */
return array(
    'prepare' => function ($modx, $site) {
        $ids = array('home' => 1);
        $page = function ($name, $parent) use ($modx, &$ids) {
            $resource = $modx->newObject('modResource');
            $resource->fromArray(array('pagetitle' => $name, 'alias' => $name, 'published' => 1, 'template' => 1, 'parent' => $parent, 'menuindex' => count($ids), 'content' => '<i>[[GetIds? &ids=`c' . $parent . '`]]</i>', 'context_key' => 'web'));
            $resource->save();
            $ids[$name] = $resource->get('id');
        };
        $page('a', 0);
        for ($i = 1; $i <= 12; $i++) {
            $page('a' . $i, $ids['a']);
        }
        $page('b', 0);
        $page('b1', $ids['b']);
        $page('b2', $ids['b']);
        $page('b11', $ids['b1']);
        $page('b111', $ids['b11']);
        return $ids;
    },
    'cases' => function ($ids) {
        $crash = PHP_VERSION_ID < 80000 ? '' : array('crash' => 'must be of type array, null given'); // 1.2.2 on a first entry it could not use
        $children = array();
        for ($i = 1; $i <= 12; $i++) {
            $children[] = 'a' . $i;
        }
        $children = implode(',', $children);
        $under_b = 'b1,b2,b11,b111';
        $all = "home,a,b,{$children},{$under_b}";
        /* label => properties, then the pages expected, or the text itself, then what 1.2.2 gave. Letters stand for the pages above */
        $calls = array(
            // The readme's examples
            'readme: a page, its children, not some of them, and one more' => array('&ids=`b, cb, -cb1, a`', 'b,b1,b2,a'),
            'readme: parents, not those of another, not one page, and one more' => array('&ids=`pb111, -pb11, -b11, a`', 'a'),
            'readme: everything, then a sample of one section' => array('&ids=`c0, sa` &sampleSize=`5`', "home,a,b,{$under_b},a1,a2,a5,a7,a10"),
            'readme: excluded once listed' => array('&ids=`a, b, -b, home`', 'a,home'),
            'readme: excluded too early' => array('&ids=`a, -b, b, home`', 'a,b,home'),
            'readme: everything in the usage line' => array('&depth=`5` &ids=`b,-cb1,home,b2,cb2` &sampleSize=`10` &invert=`1`', "-a,-a1,-a2,-a3,-a4,-a5,-a6,-a7,-a8,-a9,-a10,-a11,-a12,-b1,-b11,-b111"),
            // Each kind of entry
            'one page' => array('&ids=`a`', 'a'),
            'one page with a plus' => array('&ids=`+a`', 'a'),
            'children' => array('&ids=`cb`', $under_b),
            'children with a plus' => array('&ids=`+cb`', $under_b),
            'children of a page with none' => array('&ids=`cb2`', ''),
            'everything' => array('&ids=`c0`', $all),
            'everything, but not a section' => array('&ids=`c0, -ca, -a`', "home,b,{$under_b}"),
            'parents, up to the root' => array('&ids=`pb111`', 'b11,b1,b,0'),
            'parents of a page at the top' => array('&ids=`pa`', '0'),
            'a sample' => array('&ids=`sa` &sampleSize=`3`', 'a1,a4,a8'),
            'a sample of one' => array('&ids=`sa` &sampleSize=`1`', 'a1'),
            'a sample of zero' => array('&ids=`sa` &sampleSize=`0`', 'a1'),
            'a sample of the usual size' => array('&ids=`sa`', 'a1,a2,a4,a5,a6,a7,a8,a10,a11'),
            'a sample with a blank size' => array('&ids=`sa` &sampleSize=``', 'a1,a2,a4,a5,a6,a7,a8,a10,a11'),
            'a sample bigger than the section' => array('&ids=`sb`', 'b1,b2,b11,b111'),
            'a sample to leave out' => array('&ids=`ca, -sa` &sampleSize=`3`', ''),
            'two samples' => array('&ids=`sa, sb` &sampleSize=`2`', 'a1,a6,b1,b2'),
            'no page listed twice' => array('&ids=`b, b, cb, b1`', "b,{$under_b}"),
            // Depth
            'one level of children' => array('&ids=`cb` &depth=`1`', 'b1,b2'),
            'two levels of parents' => array('&ids=`pb111` &depth=`2`', 'b11,b1'),
            'no depth' => array('&ids=`b, cb` &depth=`0`', 'b'),
            'a blank depth' => array('&ids=`b, cb` &depth=``', 'b'),
            // Invert
            'inverted' => array('&ids=`c0, -cb, -b` &invert=`1`', "-b,-b1,-b2,-b11,-b111"),
            'inverted, with one page to leave out' => array('&ids=`c0, -b2` &invert=`1`', "home,a,b,{$children},b1,b11,b111"),
            'inverted, with nothing to leave out' => array('&ids=`c0` &invert=`1`', $all),
            'invert is zero' => array('&ids=`cb` &invert=`0`', $under_b),
            'invert is blank' => array('&ids=`cb` &invert=``', $under_b),
            // Nothing, or nothing useful
            'no ids means this page' => array('', 'b1'),
            'blank ids mean this page' => array('&ids=``', 'b1'),
            'ids of zero' => array('&ids=`0`', ''),
            'a page that does not exist' => array('&ids=`99999, c99999, p99999`', '99999'),
            'stray commas' => array('&ids=`a,,b,`', 'a,b'),
            'not a number' => array('&ids=`a, zzz, b`', 'a,b'),
            'a first entry it cannot use' => array('&ids=`+0, a`', 'a', $crash),
            'a first sample with a plus' => array('&ids=`+sb`', 'b1,b2,b11,b111', $crash),
        );
        uksort($ids, function ($a, $b) {
            return strlen($b) - strlen($a);
        });
        $numbers = function ($text) use ($ids) {
            return preg_replace_callback('/\b([cps]?)(' . implode('|', array_keys($ids)) . ')\b/', function ($match) use ($ids) {
                return $match[1] . $ids[$match[2]];
            }, $text);
        };
        $cases = array();
        foreach ($calls as $label => $call) {
            $properties = preg_replace_callback('/&ids=`[^`]*`/', function ($match) use ($numbers) {
                return $numbers($match[0]);
            }, $call[0]);
            $cases[$label] = array('tag' => "[[!GetIds? {$properties}]]", 'page' => $ids['b1'], 'expect' => $numbers($call[1]));
            if (isset($call[2])) {
                $cases[$label]['was'] = $call[2];
            }
        }
        $cases['the settings are used'] = array('tag' => $numbers('[[!GetIds? &ids=`cb`]] ') . $numbers('[[!GetIds? &ids=`sa`]]'), 'settings' => array('getids.depth' => '1', 'getids.subsample_size' => '2'), 'expect' => $numbers('b1,b2 a1,a6'));
        $cases['blank settings'] = array('tag' => $numbers('[[!GetIds? &ids=`b, cb`]] ') . $numbers('[[!GetIds? &ids=`sa` &depth=`1`]]'), 'settings' => array('getids.depth' => '', 'getids.subsample_size' => ''), 'expect' => $numbers('b a1'));
        if (PHP_VERSION_ID >= 80000) {
            $cases['blank settings']['was'] = array('crash' => 'Unsupported operand types');
        }
        $cases['cached'] = array('tag' => $numbers('[[GetIds? &ids=`cb`]]'), 'expect' => $numbers($under_b));
        $cases['twice in one page'] = array('tag' => $numbers('[[!GetIds? &ids=`cb` &invert=`1`]] [[!GetIds? &ids=`cb`]]'), 'expect' => $numbers("-home,-a,-b,-a1,-a2,-a3,-a4,-a5,-a6,-a7,-a8,-a9,-a10,-a11,-a12 {$under_b}"));
        return $cases;
    },
    'pages' => function ($ids) {
        return array('list of a section' => array('id' => $ids['b2'], 'has' => array("<i>{$ids['b1']},{$ids['b2']},{$ids['b11']},{$ids['b111']}</i>")));
    },
);
