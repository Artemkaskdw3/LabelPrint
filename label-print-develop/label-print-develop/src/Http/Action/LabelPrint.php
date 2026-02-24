<?php

namespace App\Http\Action;

use App\Http\Http;
use App\Constant;
use DI\ContainerBuilder;
use Exception;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use Slim\Psr7\Response;

class LabelPrint
{

    private string $key;
    private string $printer;
    private string $orientation;
    private int $qty;
    private string $uploadDirectory;
    private array $uploadedFiles;
    private string $appEnv;
    private string $model;
    private array $modelParams;

    public function __construct()
    {
        $this->key = '';
        $this->uploadedFiles = [];
        $this->uploadDirectory = "/var/www/html/public/uploads";


        $this->modelParams[Constant::MODEL_ZEBRA]['orientation']['command'] = Constant::ZEBRA_ORIENTATION_COMMAND;
        $this->modelParams[Constant::MODEL_ZEBRA]['orientation']['portrait'] = Constant::ZEBRA_ORIENTATION_PORTRAIT;
        $this->modelParams[Constant::MODEL_ZEBRA]['orientation']['landscape'] = Constant::ZEBRA_ORIENTATION_LANDSCAPE;
        $this->modelParams[Constant::MODEL_ATOL]['orientation']['command'] = Constant::ATOLL_ORIENTATION_COMMAND;
        $this->modelParams[Constant::MODEL_ATOL]['orientation']['portrait'] = Constant::ATOLL_ORIENTATION_PORTRAIT;
        $this->modelParams[Constant::MODEL_ATOL]['orientation']['landscape'] = Constant::ATOLL_ORIENTATION_LANDSCAPE;

        $this->appEnv = (string)getenv("APP_ENV");
        if (!$this->appEnv)
        {
            $this->appEnv = "DEV";
        }

    }

    /**
     * @throws JsonException
     * @throws Exception
     */
    public function print(Request $request, Response $response, array $args): ResponseInterface
    {
        $this->getVars($request);

        // model
        $model = self::getModel($this->printer);
        if (!$model)
            return self::error($response, 'Invalid printer name - no matching model name', 400);

        $this->model = $model;

        $containerBuilder = new ContainerBuilder();
        $container = $containerBuilder->build();
        $container->set('upload_directory', $this->uploadDirectory);

        $this->uploadDirectory = $container->get('upload_directory'); // Get path from container
        // Ensure the directory exists and is writable
        if (!is_dir($this->uploadDirectory) || !is_writable($this->uploadDirectory))
        {
            throw new Exception("Upload directory does not exist or is not writable: " . $this->uploadDirectory);
        }
        if ($this->checks() != "")
        {
            return self::error($response, $this->checks(), false, 400);
        }

        // upload file
        $containerBuilder = new ContainerBuilder();
        $container = $containerBuilder->build();
        $container->set('upload_directory', $this->uploadDirectory);
        AppFactory::setContainer($container);
        if (array_key_exists('file', $this->uploadedFiles))
        {
            $uploadedFile = $this->uploadedFiles['file'];
        } else
        {
            return self::error($response, 'Error - no file in params', false, 400);
        }
        if (!is_null($uploadedFile->getClientFilename()) && !is_null($uploadedFile->getClientFilename()))
        {
            if ($uploadedFile->getError() === UPLOAD_ERR_OK)
            {
                // Get original name and extension safely
                $originalName = $uploadedFile->getClientFilename();
                if (!$originalName)
                {
                    throw new Exception('Uploaded file has no name');
                }

                $extension = pathinfo($originalName, PATHINFO_EXTENSION);
                $extension = $extension ? strtolower($extension) : '';

                $allowedExtensions = ['pdf', 'png', 'jpg', 'jpeg', 'zpl']; // adjust as needed
                if (!in_array($extension, $allowedExtensions))
                {
                    self::error($response, 'Invalid file type: pdf, png, jpg, jpeg, zpl allowed', false, 400);
                }

                // Generate a unique, safe filename
                $rnd = bin2hex(random_bytes(8)); // 16 hex chars, e.g., a1b2c3d4e5f67890
                $safeBaseName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
                $filename = $safeBaseName . '_' . $rnd . '.' . $extension;

                // Ensure upload directory exists
                if (!is_dir($this->uploadDirectory))
                {
                    mkdir($this->uploadDirectory, 0755, true);
                }

                $filepath = $this->uploadDirectory . '/' . $filename;

                // Move the file
                $uploadedFile->moveTo($filepath);

                $res = self::doPrint($filepath, $this->printer);

                if ($res["result"] == 'error')
                {
                    return self::error($response, $res["message"], $filepath);
                } else
                {
                    return self::success($response, $res["message"], $filepath);
                }
            } else
            {
                return self::error($response, 'no file found. check POST field name', '', 400);
            }
        } else
        {
            return self::error($response, 'no file found. check POST field name', '', 400);
        }
    }

    private function getVars(Request $request): void
    {
        // ключ проекта
        $this->key = (string)$request->getParsedBody()["key"];
        // количество
        $this->qty = (int)$request->getParsedBody()["qty"];
        // принтер
        $this->printer = (string)$request->getParsedBody()["printer"];
        // ориентация
        $this->orientation = (string)$request->getParsedBody()["orientation"];
        // файлы
        $this->uploadedFiles = $request->getUploadedFiles();
    }

    /**
     * @throws JsonException
     */
    private function error(Response $response, string $txt, string $filepath = '', $status = 500): ResponseInterface
    {
        error_log(json_encode(["status" => "error", "code" => $status, "filepath" => $filepath, "message" => $txt]));
        return Http::json($response, ["status" => "error", "filepath" => $filepath, "message" => $txt], $status);
    }

    /**
     * @throws JsonException
     */
    private function success(Response $response, $txt, string $filepath = ''): ResponseInterface
    {
        error_log(json_encode(["status" => "success", "filepath" => $filepath, "message" => $txt]));
        return Http::json($response, ["status" => "success", "filepath" => $filepath, "message" => $txt], 200);
    }

    /** Печатает на принтере
     * @param string $filepath
     * @param string $printer
     * @return array
     * @throws JsonException
     * @psalm-suppress StringIncrement
     */
    private function doPrint(string $filepath, string $printer): array
    {

        // Escape arguments to prevent shell injection
        $escapedFile = escapeshellarg($filepath);
        $printer = escapeshellarg($printer);
        $orientation = escapeshellarg($this->orientation);
        $qty = $this->qty;
        if (!$qty)
            $qty = 1;

        // проверяем статус принтера
        $status = self::getStatus();
        if ($status['result'] == 'error')
            return $status;

        // Build the lp command
        //$command = "lp -o orientation-requested=$orientation -n $qty -d $escapedPrinter $escapedFile 2>&1";
        $orientation_cmd = $this->getOrientation();
        $command = "lp $orientation_cmd -n $qty -d $printer $escapedFile 2>&1";
        error_log($command);

        // Execute the command
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);

        // Log output for debugging (optional)
        if ($returnCode !== 0)
        {
            $message = "lp command failed (code $returnCode): " . implode("\n", $output);
            error_log($message);
            return ['result' => "error", "message" => $message];
        }

        // Optional: log success
        //error_log("Print job submitted successfully to printer '$printer' for file '$filepath'");

        $message = "success (code $returnCode): " . implode("\n", $output);
        return ['result' => "success", "message" => $message];
    }

    private function checks(): string
    {
        if ($this->key != 'c13b3124-0f01-11fe-dd38-a76f0ff761e9')
        {
            return ('wrong api key');
        }
        if ($this->orientation !== 'landscape')
        {
            $this->orientation = "portrait";
        } else
        {
            $this->orientation = "landscape";
        }
        if (!$this->model)
        {
            $this->model = "zebra";
        }

        if (!$this->printer)
        {
            return ('no printer name found');
        }
        if (!$this->qty)
        {
            $this->qty = 1;
        }
        return "";
    }

    /** Возвращает команду ориентации с параметром
     * @return string
     */
    function getOrientation(): string
    {
        $model = $this->modelParams[$this->model];

        $command = '-o ' . $model['orientation']['command'] . '=' . $model['orientation']['portrait'];
        if ($this->orientation == 'landscape')
            $command = '-o ' . $model['orientation']['command'] . '=' . $model['orientation']['landscape'];
        return $command;
    }


    /**
     * @param $printer
     * @return string|null
     */
    function getModel($printer): ?string
    {
        $printer = strtolower(trim($printer));
        foreach (Constant::getModels() as $item)
        {
            if (str_contains($printer, $item))
            {
                return $item;
            }
        }
        return null;
    }


    /** Список принтеров и моделей
     * @throws JsonException
     */
    public function list(Request $request, Response $response, array $args): ResponseInterface
    {
        $res = [];
        // Build the lp command
        $command = "lpstat -a | awk '{print $1}' 2>&1";

        // Execute the command
        $output = [];
        $result = [];
        $returnCode = 0;
        $arr = [];

        exec($command, $output, $returnCode);

        // Log output for debugging (optional)
        if ($returnCode !== 0)
        {
            $message = "lpstat command failed (code $returnCode): " . implode("\n", $output);
            error_log($message);
            return self::error($response, $message);
        }
        foreach ($output as $line)
        {
            $line = strtolower(trim($line));
            $model = 'NA';
            if ($res = self::getModel($line))
            {
                $model = $res;
            }

            $result['name'] = $line;
            $result['model'] = $model;
            $arr[] = $result;

        }
        return Http::json($response, ["status" => "success", "message" => $arr], 200);
        //return self::success($response, json_encode($res));
    }

    /**
     * @throws JsonException
     */
    public function ping(Request $request, Response $response, array $args): ResponseInterface
    {
        return Http::json($response, ['status'=>'success'], 200);
    }

    /** Статус принтера перед печатью
     * @throws JsonException
     */
    public function status(Request $request, Response $response, array $args): ResponseInterface
    {
        $printer = (string)$request->getQueryParams()["printer"];
        if (!$printer)
        {
            return self::error($response, "no printer found in params", 400);
        }
        $this->printer = $printer;

        $status = self::getStatus();
        if ($status['result'] == 'error')
        {
            return Http::json($response, $status, 500);
        }
        else {
            return Http::json($response, $status, 200);
        }
    }

    /**
     */
    public function getStatus(): array
    {
        $command = "lpstat -p $this->printer 2>&1";

        // Execute the command
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);

        $status = "na";
        foreach ($output as $line)
        {
            if (str_contains($line, "idle"))
            {
                $status = "idle";
            } elseif (str_contains($line, "unreachable"))
            {
                $status = "unreachable";
            } else
            {
                $status = implode("\n", $output);
            }
        }
        if ($status == 'na' || $status == 'unreachable')
        {
            $message = "printer error: $status";
            error_log($message);
            return ['result' => "error", "message" => $message];

        }


        // Log output for debugging (optional)
        if ($returnCode !== 0)
        {
            $message = "lpstat command failed (code $returnCode): " . implode("\n", $output);
            error_log($message);
            return ['result' => "error", "message" => $message];

        }
        return ['result' => "success", "message" => $status];

    }

}
