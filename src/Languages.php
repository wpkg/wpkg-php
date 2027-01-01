<?php namespace WPKG;

/**
 * Class Language for loading languages
 * @package WPKG
 */
class Languages
{
    /**
     * Default path with languages
     * @var string
     */
    private $_path = __DIR__ . '/Languages';

    /**
     * Language definitions
     * @var array
     */
    private $_languages = ['english', 'french', 'german', 'italian', 'russian', 'spanish'];

    /**
     * Language constructor.
     * @param string|null $path
     */
    public function __construct(?string $path = null)
    {
        // Overwrite path if set
        if ($path !== null) {
            $this->setPath($path);
        }
    }

    /**
     * @param string $languages_path
     * @return $this
     */
    public function setPath(string $languages_path)
    {
        $this->_path = $languages_path;
        return $this;
    }

    /**
     * @return string
     */
    public function getPath(): string
    {
        return $this->_path;
    }

    /**
     * Show all available languages or only selected
     *
     * @return array
     */
    public function getLanguages(): array
    {
        return $this->_languages;
    }

    /**
     * Load language file by name or all available languages
     *
     * @param string|null $name - Name of language
     * @return array
     */
    public function load(?string $name = null)
    {
        if ($name === null || $name === '') {
            return array_map($this->load(...), $this->getLanguages());
        }
        if (!preg_match('/\A[A-Za-z0-9_-]+\z/', $name)) {
            throw new \InvalidArgumentException('Invalid WPKG language name.');
        }
        $file = $this->getPath() . DIRECTORY_SEPARATOR . $name . '.php';
        if (!is_file($file)) {
            throw new \InvalidArgumentException('WPKG language file not found.');
        }
        return require $file;
    }
}
