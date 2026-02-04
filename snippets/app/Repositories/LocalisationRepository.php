<?php

namespace App\Repositories;

use App\Models\KeysPage;
use App\Models\Language;
use App\Models\LocalizationPages;
use App\Models\UserLocalization;

class LocalisationRepository implements Interfaces\LocalisationRepositoryInterface
{
    /**
     * @var \Illuminate\Contracts\Auth\Authenticatable|null  current user
     */
    private $current_user;

    /**
     * @var integer user native language
     */
    private $user_localisation;

    /**
     * @var integer id of english language
     */
    private $en_lang_id;

    public function __construct()
    {
        $this->current_user = auth()->user();

        if (!empty($this->current_user)) {
            $this->user_localisation = UserLocalization::where('email', $this->current_user->email)->first()->id_languages ?? 1;
            $this->en_lang_id = Language::where('short_name', 'en')->first()->id ?? 1;
        } else {
            $this->user_localisation = 1;
            $this->en_lang_id = 1;
        }
    }

    /**
     * Returns string for given key according to user localisation
     *
     * @param string $key
     * @return string translate
     */
    public function getString(string $key): string
    {
        try {
            $key_id = KeysPage::where('name_key', trim($key))->first()->id;
            $text = LocalizationPages::where('id_languages', $this->user_localisation)
                ->where('id_key_page', $key_id)
                ->first()
                ->text;

            if (empty($text)) {
                $text = LocalizationPages::where('id_languages', $this->en_lang_id)
                    ->where('id_key_page', $key_id)
                    ->first()
                    ->text;
            }

            return $text ?? '';
        } catch (\Throwable $throwable) {
            return '';
        }
    }
}
