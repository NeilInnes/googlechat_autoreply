<?php

    namespace GoogleChatAutoReply;

    class Output {
        protected static int $output_level = 2;

        public static function init(): void {
            error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
            date_default_timezone_set('UTC');
            set_time_limit(0);
            ini_set('display_errors', 1);
        }

        public static function set_output_level($level): void {
            static::$output_level = $level;
        }

        protected static function output($text, $level): void
        {
            if (!empty($text) && $level <= static::$output_level) {
                $prepend = date('Y-m-d H:i:s').' ['.static::get_output_level_text($level).'] ';
                echo $prepend.str_replace("\n", "\n".$prepend, $text).PHP_EOL;
            }
        }

        protected static function get_output_level_text($level): string
        {
            return match ($level) {
                0 => ' FATAL',
                1 => ' ERROR',
                2 => ' WARN ',
                3 => ' INFO ',
                4 => ' DEBUG',
                5 => ' DEBUG',
                default => 'UNKNOWN',
            };
        }

        public static function fatal($text): void
        {
            static::output($text, 0);
        }

        public static function error($text): void
        {
            static::output($text, 1);
        }

        public static function warn($text): void
        {
            static::output($text, 2);
        }

        public static function info($text): void
        {
            static::output($text, 3);
        }

        public static function debug($text): void
        {
            static::output($text, 4);
        }

        public static function verbose($text): void
        {
            static::output($text, 5);
        }
    }