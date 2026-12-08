<?php
namespace local_assigntostudents;
defined('MOODLE_INTERNAL') || die();
/** Pure selection and condition-tree functions. */
class policy {
    const TYPE = 'assigntostudents';
    public static function ids($values): array {
        if (!is_array($values)) { throw new \InvalidArgumentException('ids'); }
        $out = [];
        foreach ($values as $v) {
            if ((!is_int($v) && (!is_string($v) || !ctype_digit($v))) || (int)$v <= 0) {
                throw new \InvalidArgumentException('id');
            }
            $out[] = (int)$v;
        }
        $out = array_values(array_unique($out)); sort($out, SORT_NUMERIC); return $out;
    }
    public static function normalise(array $v): array {
        $mode = $v['mode'] ?? '';
        if (!in_array($mode, ['all','batch','individual'], true)) { throw new \InvalidArgumentException('mode'); }
        return ['mode'=>$mode, 'batches'=>$mode === 'batch' ? self::ids($v['batches'] ?? []) : [],
            'students'=>$mode === 'all' ? [] : self::ids($v['students'] ?? [])];
    }
    /** Strip only our condition. Keep each surviving standard restriction and its display flag. */
    public static function strip($node) {
        if (!is_array($node) || ($node['type'] ?? '') === self::TYPE) { return null; }
        if (!isset($node['c'])) { return $node; }
        $children = []; $flags = [];
        foreach ($node['c'] as $i=>$child) {
            $clean = self::strip($child);
            if ($clean === null) { continue; }
            $children[] = $clean;
            if (isset($node['showc'])) { $flags[] = (bool)($node['showc'][$i] ?? true); }
        }
        if (!$children) { return null; }
        $node['c'] = $children;
        if (isset($node['showc'])) { $node['showc'] = $flags; }
        return $node;
    }
    /** Enforce assignment AND the existing native expression (including OR/NOT). */
    public static function protect(?string $json): string {
        $original = $json ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : null;
        $tree = self::strip($original);
        $marker = ['type'=>self::TYPE];
        if (!$tree) { return json_encode(['op'=>'&','c'=>[$marker],'showc'=>[false]], JSON_THROW_ON_ERROR); }
        if (($tree['op'] ?? '') === '&') {
            $tree['c'][] = $marker; $tree['showc'][] = false;
            return json_encode($tree, JSON_THROW_ON_ERROR);
        }
        // Preserve the root visibility behaviour of an OR or negated tree.
        // For NOT-OR, retain each child's flag by distributing NOT over its children.
        if (($tree['op'] ?? '') === '!|') {
            $children = []; $flags = $tree['showc'];
            foreach ($tree['c'] as $child) { $children[] = ['op'=>'!|','c'=>[$child]]; }
            $children[] = $marker; $flags[] = false;
            return json_encode(['op'=>'&','c'=>$children,'showc'=>$flags], JSON_THROW_ON_ERROR);
        }
        $show = (bool)($tree['show'] ?? true);
        unset($tree['show'], $tree['showc']);
        return json_encode(['op'=>'&','c'=>[$tree,$marker],'showc'=>[$show,false]], JSON_THROW_ON_ERROR);
    }
}
