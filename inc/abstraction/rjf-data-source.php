<?php

interface Data_Source_Interface {

    /*
     *  Get the source
     */
    public function get($path);

    public  function get_Type($path, $context);
}
