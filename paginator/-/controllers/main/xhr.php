<?php namespace std\ui\grid\paginator\controllers\main;

class Xhr extends \Controller
{
    public $allow = self::XHR;

    public function setPage($page)
    {
        $gridData = &$this->s('^|');

        $gridData['pager']['page'] = (int)$page ?: 1;

        $this->c('~:reload|');
        $this->c('^:reload|');
    }
}
