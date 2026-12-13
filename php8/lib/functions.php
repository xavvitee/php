<?php
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function formatDate(string $d): string
{
    return date('d.m.Y H:i', strtotime($d));
}
