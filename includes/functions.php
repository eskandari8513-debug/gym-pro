<?php

function redirect($url)
{
    header("Location: $url");
    exit();
}

function alert($message)
{
    echo "<script>alert('$message');</script>";
}