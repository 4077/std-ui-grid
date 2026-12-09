<?php namespace std\ui\grid\perPageSelector\controllers\main;

class Xhr extends \Controller
{
    public $allow = self::XHR;

    public function setPerPage()
    {
        $gridData = &$this->s('^|');

        $gridData['pager']['per_page'] = (int)$this->data('value') ?: 1;

        $this->c('^:reload|');
        $this->c('@paginator~:reload|');
    }
}
