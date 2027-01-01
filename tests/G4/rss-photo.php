<?php

use App\Domain\Pipeline\{ReviewStore,RssPhoto};
use Illuminate\Validation\ValidationException;

require getenv('NEWSROOM_AUTOLOAD') ?: __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/../../app/Domain/Pipeline/RssPhoto.php';
require_once __DIR__.'/../../app/Domain/Pipeline/ReviewStore.php';

foreach (['', '<svg/>', '<html>Unavailable</html>', 'GIF89a'.str_repeat('x',48)] as $input) {
    try {
        RssPhoto::sanitize($input);
        throw new LogicException('Invalid image accepted');
    } catch (RuntimeException $e) {
        if ($e->getMessage()!=='invalid_image') throw $e;
    }
}
$container=new Illuminate\Container\Container();
Illuminate\Support\Facades\Facade::setFacadeApplication($container);
$container->instance('validator',new Illuminate\Validation\Factory(
    new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(),'id')
));
try {
    (new ReviewStore)->decide(0,0,str_repeat('a',64),'approved');
    throw new LogicException('Missing image rights accepted');
} catch (ValidationException $e) {
    if (!isset($e->errors()['rights'])) throw $e;
}
echo "Invalid media and approval without rights rejected\n";
