<?php namespace WPKG\Drivers;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use WPKG\Interfaces\Import;

class XMLImport implements Import
{
    /**
     * Import a WPKG XML document from a string; return false for an unknown document type.
     *
     * @throws InvalidArgumentException For malformed XML or a document with a DTD.
     */
    public function import($data)
    {
        if (!is_string($data) || $data === '') {
            throw new InvalidArgumentException('Expected a non-empty WPKG XML string.');
        }

        $document = new DOMDocument();
        // Do not load DTDs or substitute entities, even on older libxml versions.
        if (!$document->loadXML($data, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
            || $document->doctype !== null
        ) {
            throw new InvalidArgumentException('Invalid WPKG XML or unsupported document type declaration.');
        }

        $root = $document->documentElement;
        $data = $this->elementData($root);

        return match ($root->localName) {
            'config' => (new XML\Config())->import($data),
            'hosts' => (new XML\Hosts())->import($data['host'] ?? []),
            'profiles' => (new XML\Profiles())->import($data['profile'] ?? []),
            'packages' => (new XML\Packages())->import($data['package'] ?? []),
            'package' => (new XML\Packages())->import($data),
            'wpkg' => match (true) {
                isset($data['package']) => (new XML\Packages())->import($data['package']),
                isset($data['profile']) => (new XML\Profiles())->import($data['profile']),
                default => (new XML\Hosts())->import($data['host'] ?? []),
            },
            default => false,
        };
    }

    /** Keep the array shape accepted by the public per-document importers. */
    private function elementData(DOMElement $element): array
    {
        $data = ['@attributes' => []];
        foreach ($element->attributes as $attribute) {
            if ($attribute->namespaceURI === null) {
                $data['@attributes'][$attribute->name] = $attribute->value;
            }
        }

        $children = [];
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement
                && ($child->namespaceURI === null || $child->namespaceURI === $element->namespaceURI)
            ) {
                $children[$child->localName][] = $this->elementData($child);
            }
        }
        foreach ($children as $name => $items) {
            $data[$name] = count($items) === 1 ? $items[0] : $items;
        }

        return $data;
    }
}
