<?php

namespace Tabula17\Satelles\Xml;

use DOMElement;
use Exception;
use SimpleXMLElement;
use Tabula17\Satelles\Xml\Exception\InvalidXmlException;
use const PHP_VERSION_ID;

/**
 * A class for managing and manipulating XML elements, extending the functionality of SimpleXMLElement.
 */
class XmlPart extends SimpleXMLElement
{
    //private null|XmlPart|DOMElement $domCache = null;

    /**
     * @param string $xmlFile
     * @throws Exception
     */
    public function __construct(string $xmlFile)
    {
        if (PHP_VERSION_ID < 80000) {
            libxml_disable_entity_loader(true);
        }
        // libxml_get_last_error() es global: en workers persistentes (Swoole)
        // puede arrastrar errores de requests anteriores. Limpiar antes de
        // parsear evita falsos "XML mal formado" en el segundo request.
        libxml_clear_errors();
        parent::__construct($xmlFile, LIBXML_NOCDATA | LIBXML_NOENT | LIBXML_NONET);
        $error = libxml_get_last_error();
        if ($error !== false) {
            throw new InvalidXmlException("XML mal formado o inseguro: {$xmlFile} ({$error->message})");
        }
    }
/*
    public function __destruct()
    {
        $this->domCache = null;
    }


    private function asDomNode(): XmlPart|DOMElement
    {
        if ($this->domCache === null) {
            $this->domCache = dom_import_simplexml($this);
        }
        return $this->domCache;
    }*/

    /**
     * Replaces the current SimpleXMLElement with the provided SimpleXMLElement.
     *
     * @param SimpleXMLElement $element The new XML element to replace the current element with.
     * @return void
     */
    public function replace(SimpleXMLElement $element): void
    {
        $dom = dom_import_simplexml($this);
        $import = $dom->ownerDocument->importNode(dom_import_simplexml($element), true);
        $dom->parentNode->replaceChild($import, $dom);
    }

    /**
     * Replaces the current XML element with the provided text content.
     *
     * @param string $text The text content to replace the current XML element with.
     * @return void
     */
    public function replaceWithText(string $text): void
    {
        $dom = dom_import_simplexml($this);
        $parent = $dom->parentNode;
        if ($parent === null) {
            return;
        }
        $parent->replaceChild($dom->ownerDocument->createTextNode($text), $dom);
    }

    /**
     * Deletes the current XML element from its parent.
     *
     * @return void
     */
    public function delete(): void
    {
        $dom = dom_import_simplexml($this);
        // Durante el procesamiento de loops un nodo puede ya haber sido
        // removido (o ser la raíz), en cuyo caso parentNode es null.
        if ($dom->parentNode !== null) {
            $dom->parentNode->removeChild($dom);
        }
    }

    /**
     * @return string|null
     */
    public function getNodePath(): ?string
    {
        return dom_import_simplexml($this)->getNodePath();
    }

    /**
     * Creates a duplicate of the current XML element and inserts it before the original element.
     *
     * @return XmlPart The duplicated XML element.
     */
    public function duplicate(): XmlPart
    {
        $dom = dom_import_simplexml($this);
        $clone = $dom->ownerDocument->importNode($dom->cloneNode(true), true);
        $dom->parentNode->insertBefore($clone, $dom);

        // No resolver el clon con `$this->xpath($path)`: el nodo puede estar
        // desconectado del documento (p. ej. durante loops) y XPath devuelve
        // un array vacío, haciendo que el índice [0] sea null.
        // simplexml_import_dom apunta directamente al nodo insertado.
        $part = simplexml_import_dom($clone, static::class);
        if (!$part instanceof XmlPart) {
            throw new \RuntimeException(
                'No se pudo duplicar el nodo XML' . ($dom->getNodePath() ? " ({$dom->getNodePath()})" : '')
            );
        }
        return $part;
    }

    /**
     * Sets an attribute on the current XML element with the specified name and value.
     *
     * @param string $name The name of the attribute to set.
     * @param string $value The value to assign to the attribute.
     * @return void
     */
    public function setAttribute(string $name, string $value): void
    {
        $dom = dom_import_simplexml($this);
        $dom->setAttribute($name, $value);

    }

    public function setAttributes(array $attributes): void
    {
        foreach ($attributes as $name => $value) {
            $this->setAttribute($name, $value);
        }
    }

    public function hasAttribute(string $name): bool
    {
        $dom = dom_import_simplexml($this);
        return $this->$dom->hasAttribute($name);
    }

    /**
     * @param string $name
     * @return void
     */
    public function removeAttribute(string $name): void
    {
        $dom = dom_import_simplexml($this);
        $dom->removeAttribute($name);
    }
}