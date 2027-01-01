<?php namespace WPKG\Drivers;

use \Spatie\ArrayToXml\ArrayToXml;
use \WPKG\Interfaces\Export;

class XML implements Export
{
    /**
     * Build configuration file from data in array
     *
     * @param   array $array - Incoming array for convert
     * @param   string $mode - Work mode, Hosts, Packages etc
     * @return  string
     */
    public function build(array $array, string $mode): string
    {
        $driver = match ($mode) {
            'Config' => XML\Config::class,
            'Hosts' => XML\Hosts::class,
            'Packages' => XML\Packages::class,
            'Profiles' => XML\Profiles::class,
            default => throw new \InvalidArgumentException('Unsupported WPKG XML mode.'),
        };
        $root = [
            'rootElementName' => $driver::ROOT,
            '_attributes' => $driver::ROOT_ATTRIBUTES,
        ];

        $data = $this->serialize($array);
        if ($mode === 'Config') {
            $data = array_replace(array_intersect_key(array_flip(['param', 'languages', 'variables']), $data), $data);
        }
        return (new ArrayToXml($data, $root, true, 'UTF-8'))->prettify()->toXml();
    }

    /**
     * Format of array must be changed little bit
     *
     * @param   array $array - Incoming normal array
     * @return  array
     */
    private function serialize(array $array): array
    {
        $out = [];
        foreach ($array as $a_key => $a_value) {
            switch (true) {

                case ($a_key == 'package'):
                    foreach ($a_value as $v_key => $v_value) {

                        // Parse checks array
                        if (isset($v_value['checks'])) {
                            foreach ($v_value['checks'] as $c_key => $c_value) {
                                foreach ($c_value as $c_item) {
                                    $out[$a_key][$v_key]['check'][]['_attributes'] = array_merge(['type' => $c_key], $c_item);
                                }
                            }
                            unset($v_value['checks']);
                        }

                        // Parse variables array
                        if (isset($v_value['variables'])) {
                            foreach ($v_value['variables'] as $vv_key => $vv_value) {
                                $out[$a_key][$v_key]['variable'][]['_attributes'] = $vv_value;
                            }
                            unset($v_value['variables']);
                        }

                        // Parse commands array
                        if (isset($v_value['commands'])) {
                            // Every command must be a single element
                            foreach ($v_value['commands'] as $c_key => $c_value) {
                                foreach ($c_value as $c_item) {
                                    $array = [];
                                    // Parse exit codes
                                    if (isset($c_item['exits'])) {
                                        foreach ($c_item['exits'] as $exit) {
                                            $array['exit'][]['_attributes'] = $exit;
                                        }
                                        // We need unset original array with exits from source array
                                        unset($c_item['exits']);
                                    }
                                    $array['_attributes'] = array_merge(['type' => $c_key], $c_item);
                                    $out[$a_key][$v_key]['commands']['command'][] = $array;
                                }
                            }
                            // Unset original commands from source array
                            unset($v_value['commands']);
                        }

                        $out[$a_key][$v_key]['_attributes'] = $v_value;
                    }
                    break;

                case ($a_key == 'profile'):
                    foreach ($a_value as $v_key => $v_value) {
                        $out[$a_key][$v_key]['_attributes']['id'] = $v_value['id'];

                        if (isset($v_value['depends'])) {
                            if (!is_array($v_value['depends'])) {
                                $out[$a_key][$v_key]['depends'][]['_attributes']['profile-id'] = $v_value['depends'];
                            } else {
                                foreach ($v_value['depends'] as $depend) {
                                    $out[$a_key][$v_key]['depends'][]['_attributes']['profile-id'] = $depend;
                                }
                            }
                        }

                        if (isset($v_value['packages'])) {
                            if (!is_array($v_value['packages'])) {
                                $out[$a_key][$v_key]['package'][]['_attributes']['package-id'] = $v_value['packages'];
                            } else {
                                foreach ($v_value['packages'] as $package) {
                                    $out[$a_key][$v_key]['package'][]['_attributes']['package-id'] = $package;
                                }
                            }
                        }
                    }
                    break;

                case ($a_key == 'host'):
                    foreach ($a_value as $v_key => $v_value) {
                        if (!is_array($v_value['profile-id'] ?? null)) {
                            $out[$a_key][$v_key]['_attributes'] = $v_value;
                        } else {
                            $profiles = array_values($v_value['profile-id']);
                            unset($v_value['profile-id']);
                            if ($profiles !== []) {
                                $v_value['profile-id'] = array_shift($profiles);
                            }
                            $out[$a_key][$v_key]['_attributes'] = $v_value;
                            foreach ($profiles as $profile) {
                                $out[$a_key][$v_key]['profile'][] = ['_attributes' => ['id' => $profile]];
                            }
                        }
                    }
                    break;

                case ($a_key == 'param'):
                    foreach ($a_value as $v_key => $v_value) {
                        $out[$a_key][$v_key]['_attributes'] = $v_value;
                    }
                    break;

                case ($a_key == 'variables'):
                    foreach ($a_value as $v_key => $v_value) {
                        $out[$a_key]['variable'][$v_key]['_attributes'] = $v_value;
                    }
                    break;

                case ($a_key == 'languages'):
                    foreach ($a_value as $v_key => $v_value) {
                        $out[$a_key]['language'][$v_key]['_attributes'] = ['lcid' => $v_value['lcid']];

                        foreach ($v_value['strings'] as $string) {
                            $out[$a_key]['language'][$v_key]['string'][] = [
                                '_attributes' => ['id' => $string['id']],
                                '_cdata' => $string['text']
                            ];
                        }
                    }
                    break;
            }
        }

        return $out;
    }
}
